<?php
/**
 * One Elementor widget per section. The controls come from the field list in sections.php.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

// phpcs:disable Generic.Files.OneObjectStructurePerFile, PEAR.NamingConventions.ValidClassName -- small generated family of classes.

abstract class AAD_Widget extends \Elementor\Widget_Base {

	const KEY = '';

	public function get_name() {
		return 'aad-' . str_replace( '_', '-', static::KEY );
	}

	public function get_title() {
		return aad_sections()[ static::KEY ]['title'];
	}

	public function get_icon() {
		return aad_sections()[ static::KEY ]['icon'];
	}

	public function get_categories() {
		return array( 'alanfal' );
	}

	public function get_keywords() {
		return array( 'al anfal', 'alanfal', static::KEY );
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/** Our lists change when a service or event is added, so the output is never cached by Elementor. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'alanfal-core' ) ) );
		foreach ( aad_sections()[ static::KEY ]['fields'] as $key => $f ) {
			$this->add_control( $key, self::control( $f ) );
		}
		$this->end_controls_section();
	}

	/** Field list entry => Elementor control. */
	protected static function control( $f ) {
		$c = array(
			'label'       => $f['label'],
			'default'     => $f['default'],
			'label_block' => true,
		);
		switch ( $f['type'] ) {
			case 'textarea':
				return $c + array( 'type' => Controls_Manager::TEXTAREA );
			case 'number':
				return $c + array(
					'type' => Controls_Manager::NUMBER,
					'min'  => 0,
				);
			case 'select':
				return $c + array(
					'type'    => Controls_Manager::SELECT,
					'options' => $f['extra'],
				);
			case 'icon':
				return $c + array(
					'type'    => Controls_Manager::SELECT2,
					'options' => aad_icon_choices(),
				);
			case 'switch':
				$c['label_block'] = false;
				return $c + array( 'type' => Controls_Manager::SWITCHER );
			case 'url':
				$c['default'] = array( 'url' => $f['default'] );
				return $c + array(
					'type'    => Controls_Manager::URL,
					'options' => array( 'url', 'is_external' ),
				);
			case 'image':
				$c['default'] = array( 'url' => $f['default'] );
				return $c + array( 'type' => Controls_Manager::MEDIA );
			case 'repeater':
				$r = new Repeater();
				foreach ( $f['extra'] as $k => $sub ) {
					$r->add_control( $k, self::control( $sub ) );
				}
				$c['default'] = aad_el_rows( $f, $f['default'] );
				return $c + array(
					'type'        => Controls_Manager::REPEATER,
					'fields'      => $r->get_controls(),
					'title_field' => '{{{ label }}}',
				);
		}
		return $c + array( 'type' => Controls_Manager::TEXT );
	}

	protected function render() {
		aad_section( static::KEY, $this->get_settings_for_display() );
	}
}

class AAD_Widget_hero extends AAD_Widget {
	const KEY = 'hero';
}
class AAD_Widget_cards extends AAD_Widget {
	const KEY = 'cards';
}
class AAD_Widget_events extends AAD_Widget {
	const KEY = 'events';
}
class AAD_Widget_services_tabs extends AAD_Widget {
	const KEY = 'services_tabs';
}
class AAD_Widget_story extends AAD_Widget {
	const KEY = 'story';
}
class AAD_Widget_process extends AAD_Widget {
	const KEY = 'process';
}
class AAD_Widget_countries extends AAD_Widget {
	const KEY = 'countries';
}
class AAD_Widget_services extends AAD_Widget {
	const KEY = 'services';
}
class AAD_Widget_features extends AAD_Widget {
	const KEY = 'features';
}
class AAD_Widget_duo extends AAD_Widget {
	const KEY = 'duo';
}
class AAD_Widget_posts extends AAD_Widget {
	const KEY = 'posts';
}
class AAD_Widget_faqs extends AAD_Widget {
	const KEY = 'faqs';
}
class AAD_Widget_reviews extends AAD_Widget {
	const KEY = 'reviews';
}
class AAD_Widget_connect extends AAD_Widget {
	const KEY = 'connect';
}
class AAD_Widget_form extends AAD_Widget {
	const KEY = 'form';
}
class AAD_Widget_page_hero extends AAD_Widget {
	const KEY = 'page_hero';
}
class AAD_Widget_stats extends AAD_Widget {
	const KEY = 'stats';
}
class AAD_Widget_contact extends AAD_Widget {
	const KEY = 'contact';
}
class AAD_Widget_sitemap extends AAD_Widget {
	const KEY = 'sitemap';
}
