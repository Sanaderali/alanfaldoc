<?php
/**
 * Al Anfal object cache: WordPress keeps what it read from the database in the memory of the web server (APCu),
 * so the next page does not ask again. Copied to wp-content/object-cache.php by the deploy.
 *
 * The terminal (WP-CLI, cron) has its own memory. It never reads this cache, and when it changes something it
 * writes a new number to wp-content/cache/aad-cache-key, which makes the web server start with a clean cache.
 *
 * @package AlAnfalCore
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors, Squiz.Commenting, Generic.Commenting
defined( 'ABSPATH' ) || exit;

define( 'AAD_OBJECT_CACHE', 1 );

function wp_cache_init() {
	$GLOBALS['wp_object_cache'] = new WP_Object_Cache();
	// Temporary values (transients) stay in the database: they must survive a restart of the web server.
	wp_using_ext_object_cache( false );
}
function wp_cache_add( $key, $data, $group = '', $expire = 0 ) {
	return $GLOBALS['wp_object_cache']->add( $key, $data, $group, (int) $expire );
}
function wp_cache_add_multiple( array $data, $group = '', $expire = 0 ) {
	$out = array();
	foreach ( $data as $k => $v ) {
		$out[ $k ] = wp_cache_add( $k, $v, $group, $expire );
	}
	return $out;
}
function wp_cache_replace( $key, $data, $group = '', $expire = 0 ) {
	return $GLOBALS['wp_object_cache']->replace( $key, $data, $group, (int) $expire );
}
function wp_cache_set( $key, $data, $group = '', $expire = 0 ) {
	return $GLOBALS['wp_object_cache']->set( $key, $data, $group, (int) $expire );
}
function wp_cache_set_multiple( array $data, $group = '', $expire = 0 ) {
	$out = array();
	foreach ( $data as $k => $v ) {
		$out[ $k ] = wp_cache_set( $k, $v, $group, $expire );
	}
	return $out;
}
function wp_cache_get( $key, $group = '', $force = false, &$found = null ) {
	return $GLOBALS['wp_object_cache']->get( $key, $group, $force, $found );
}
function wp_cache_get_multiple( $keys, $group = '', $force = false ) {
	return $GLOBALS['wp_object_cache']->get_multiple( $keys, $group, $force );
}
function wp_cache_delete( $key, $group = '' ) {
	return $GLOBALS['wp_object_cache']->delete( $key, $group );
}
function wp_cache_delete_multiple( array $keys, $group = '' ) {
	$out = array();
	foreach ( $keys as $k ) {
		$out[ $k ] = wp_cache_delete( $k, $group );
	}
	return $out;
}
function wp_cache_incr( $key, $offset = 1, $group = '' ) {
	return $GLOBALS['wp_object_cache']->incr( $key, (int) $offset, $group );
}
function wp_cache_decr( $key, $offset = 1, $group = '' ) {
	return $GLOBALS['wp_object_cache']->incr( $key, -1 * (int) $offset, $group );
}
function wp_cache_flush() {
	return $GLOBALS['wp_object_cache']->flush();
}
function wp_cache_flush_runtime() {
	return $GLOBALS['wp_object_cache']->flush_runtime();
}
function wp_cache_flush_group( $group ) {
	return $GLOBALS['wp_object_cache']->flush_group( $group );
}
function wp_cache_supports( $feature ) {
	return in_array( $feature, array( 'add_multiple', 'set_multiple', 'get_multiple', 'delete_multiple', 'flush_runtime', 'flush_group' ), true );
}
function wp_cache_close() {
	return true;
}
function wp_cache_add_global_groups( $groups ) {
	$GLOBALS['wp_object_cache']->add_global_groups( $groups );
}
function wp_cache_add_non_persistent_groups( $groups ) {
	$GLOBALS['wp_object_cache']->add_non_persistent_groups( $groups );
}
function wp_cache_switch_to_blog( $blog_id ) {
	$GLOBALS['wp_object_cache']->switch_to_blog( $blog_id );
}

#[AllowDynamicProperties]
class WP_Object_Cache {
	public $cache_hits   = 0;
	public $cache_misses = 0;
	private $mem         = array();
	private $global      = array();
	private $local       = array();
	private $blog        = '';
	private $on;
	private $file;
	private $salt;

	/** Nothing is kept longer than this, whatever happens. */
	const MAX = 1800;

	public function __construct() {
		$this->on   = 'cli' !== PHP_SAPI && function_exists( 'apcu_enabled' ) && apcu_enabled();
		$this->file = WP_CONTENT_DIR . '/cache/aad-cache-key';
		$this->blog = is_multisite() ? get_current_blog_id() . ':' : '';
		$this->salt = 'aad' . substr( md5( ABSPATH ), 0, 8 ) . ( $this->on ? (string) @file_get_contents( $this->file ) : '' ) . ':';
	}

	/** Is the memory of the web server in use? */
	public function is_shared() {
		return $this->on;
	}

	private function id( $key, $group ) {
		return ( isset( $this->global[ $group ] ) ? '' : $this->blog ) . $key;
	}
	private function shared( $group ) {
		return $this->on && ! isset( $this->local[ $group ] );
	}
	private function valid( $key ) {
		return is_int( $key ) || ( is_string( $key ) && '' !== trim( $key ) );
	}

	public function get( $key, $group = '', $force = false, &$found = null ) {
		$found = false;
		if ( ! $this->valid( $key ) ) {
			return false;
		}
		$group = $group ? $group : 'default';
		$id    = $this->id( $key, $group );
		if ( isset( $this->mem[ $group ] ) && array_key_exists( $id, $this->mem[ $group ] ) && ( ! $force || ! $this->shared( $group ) ) ) {
			$found = true;
		} elseif ( $this->shared( $group ) ) {
			$v = apcu_fetch( $this->salt . $group . ':' . $id, $found );
			if ( $found ) {
				$this->mem[ $group ][ $id ] = $v;
			}
		}
		if ( ! $found ) {
			++$this->cache_misses;
			return false;
		}
		++$this->cache_hits;
		$v = $this->mem[ $group ][ $id ];
		return is_object( $v ) ? clone $v : $v;
	}

	public function get_multiple( $keys, $group = '', $force = false ) {
		$group = $group ? $group : 'default';
		if ( $this->shared( $group ) ) {
			// One trip for everything that is not known yet.
			$ask = array();
			foreach ( $keys as $k ) {
				if ( $this->valid( $k ) && ( $force || ! isset( $this->mem[ $group ] ) || ! array_key_exists( $this->id( $k, $group ), $this->mem[ $group ] ) ) ) {
					$ask[ $this->salt . $group . ':' . $this->id( $k, $group ) ] = $this->id( $k, $group );
				}
			}
			foreach ( $ask ? (array) apcu_fetch( array_keys( $ask ) ) : array() as $long => $v ) {
				if ( isset( $ask[ $long ] ) ) {
					$this->mem[ $group ][ $ask[ $long ] ] = $v;
				}
			}
		}
		$out = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = $this->get( $k, $group );
		}
		return $out;
	}

	public function set( $key, $data, $group = '', $expire = 0 ) {
		if ( ! $this->valid( $key ) ) {
			return false;
		}
		$group = $group ? $group : 'default';
		$id    = $this->id( $key, $group );
		$data  = is_object( $data ) ? clone $data : $data;

		$this->mem[ $group ][ $id ] = $data;
		if ( $this->shared( $group ) ) {
			apcu_store( $this->salt . $group . ':' . $id, $data, $expire > 0 ? min( $expire, self::MAX ) : self::MAX );
		}
		return true;
	}

	public function add( $key, $data, $group = '', $expire = 0 ) {
		if ( wp_suspend_cache_addition() || ! $this->valid( $key ) ) {
			return false;
		}
		$this->get( $key, $group, false, $found );
		return $found ? false : $this->set( $key, $data, $group, $expire );
	}

	public function replace( $key, $data, $group = '', $expire = 0 ) {
		$this->get( $key, $group, false, $found );
		return $found ? $this->set( $key, $data, $group, $expire ) : false;
	}

	public function delete( $key, $group = '' ) {
		if ( ! $this->valid( $key ) ) {
			return false;
		}
		$group = $group ? $group : 'default';
		$id    = $this->id( $key, $group );
		$had   = isset( $this->mem[ $group ] ) && array_key_exists( $id, $this->mem[ $group ] );
		unset( $this->mem[ $group ][ $id ] );
		if ( $this->shared( $group ) ) {
			$had = apcu_delete( $this->salt . $group . ':' . $id ) || $had;
		}
		return $had;
	}

	public function incr( $key, $offset = 1, $group = '' ) {
		$v = $this->get( $key, $group, true, $found );
		if ( ! $found ) {
			return false;
		}
		$v = max( 0, ( is_numeric( $v ) ? $v : 0 ) + $offset );
		$this->set( $key, $v, $group );
		return $v;
	}

	/** Everything is forgotten, here and in the web server. */
	public function flush() {
		$this->mem = array();
		$dir       = dirname( $this->file );
		if ( ! is_dir( $dir ) ) {
			@mkdir( $dir, 0755, true );
		}
		$new = uniqid( '', true );
		if ( @file_put_contents( $this->file . '.' . getmypid(), $new ) ) {
			@rename( $this->file . '.' . getmypid(), $this->file );
			$this->salt = 'aad' . substr( md5( ABSPATH ), 0, 8 ) . $new . ':';
		} elseif ( $this->on ) {
			apcu_clear_cache();
		}
		return true;
	}

	public function flush_runtime() {
		$this->mem = array();
		return true;
	}

	public function flush_group( $group ) {
		unset( $this->mem[ $group ] );
		if ( $this->shared( $group ) ) {
			apcu_delete( new APCUIterator( '/^' . preg_quote( $this->salt . $group . ':', '/' ) . '/' ) );
		}
		return true;
	}

	public function add_global_groups( $groups ) {
		$this->global += array_fill_keys( (array) $groups, true );
	}
	public function add_non_persistent_groups( $groups ) {
		$this->local += array_fill_keys( (array) $groups, true );
	}
	public function switch_to_blog( $blog_id ) {
		$this->blog = is_multisite() ? (int) $blog_id . ':' : '';
	}
	public function stats() {
		echo '<p>' . (int) $this->cache_hits . ' / ' . (int) $this->cache_misses . '</p>';
	}
}
