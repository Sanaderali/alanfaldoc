<?php
/**
 * The page sections. Each entry is one Elementor widget: its editable fields (with the current website text as default)
 * and the function that prints it. The same functions print the page when Elementor is switched off.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** Field shortcut: type, label, default, extra (options for select, sub-fields for a repeater). */
function aad_f( $type, $label, $default = '', $extra = array() ) {
	return array(
		'type'    => $type,
		'label'   => $label,
		'default' => $default,
		'extra'   => $extra,
	);
}

function aad_sections() {
	static $all = null;
	if ( null !== $all ) {
		return $all;
	}
	$bg     = aad_f( 'select', __( 'Background', 'alanfal-core' ), 'white', array( 'white' => 'White', 'pale' => 'Light green', 'cream' => 'Light grey' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
	$with   = function ( $v ) use ( $bg ) {
		$bg['default'] = $v;
		return $bg;
	};
	$photo  = AAD_URL . 'assets/photos/';
	$team   = AAD_URL . 'assets/img/hero-team.webp';
	$t      = function ( $l, $d = '' ) {
		return aad_f( 'text', $l, $d );
	};
	$a      = function ( $l, $d = '' ) {
		return aad_f( 'textarea', $l, $d );
	};
	$u      = function ( $l, $d = '' ) {
		return aad_f( 'url', $l, $d );
	};
	$groups = array( '' => __( 'All', 'alanfal-core' ) );
	$types  = $groups;
	$fgroup = $groups;
	if ( is_admin() || wp_doing_ajax() ) {
		foreach ( array(
			'aad_service_group' => 'groups',
			'aad_event_type'    => 'types',
			'aad_faq_group'     => 'fgroup',
		) as $tax => $var ) {
			$terms = taxonomy_exists( $tax ) ? get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
				)
			) : array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				${$var}[ $term->slug ] = $term->name;
			}
		}
	}

	$all = array(
		'hero'          => array(
			'title'  => __( 'Hero (top of home page)', 'alanfal-core' ),
			'icon'   => 'eicon-banner',
			'fields' => array(
				'eyebrow'   => $t( __( 'Small line', 'alanfal-core' ), 'Al Anfal Documents Clearing Services in Dubai' ),
				'title'     => $a( __( 'Heading (*stars* = highlight colour)', 'alanfal-core' ), "Document clearing and\n*business setup*\nin Dubai" ),
				'text'      => $a( __( 'Text', 'alanfal-core' ), 'Company formation, trade licences, government approvals, attestation and visa application support, prepared and submitted for you by a team that works with Dubai authorities every day.' ),
				'btn1'      => $t( __( 'Button', 'alanfal-core' ), 'Get a Free Quote' ),
				'btn1_url'  => $u( __( 'Button link', 'alanfal-core' ), '/contact/' ),
				'btn2'      => $t( __( 'Second link', 'alanfal-core' ), 'Explore our services' ),
				'btn2_url'  => $u( __( 'Second link address', 'alanfal-core' ), '/services/' ),
				'image'     => aad_f( 'image', __( 'Picture', 'alanfal-core' ), $team ),
				'image_alt' => $t( __( 'Picture description', 'alanfal-core' ), 'About Al Anfal Doc: the team that handles your Dubai paperwork' ),
				'scene'     => aad_f( 'switch', __( 'Show the 3D scene instead of the picture', 'alanfal-core' ), 'yes' ),
				'video'     => $u( __( 'Video file (mp4), optional', 'alanfal-core' ) ),
				'caption'   => $t( __( 'Line under the picture', 'alanfal-core' ), 'Checked before submission. No hidden costs.' ),
				'items'     => aad_f(
					'repeater',
					__( 'Quick links', 'alanfal-core' ),
					array(
						array( 'icon' => 'building', 'label' => 'Company setup', 'url' => '/services/company-formation/' ),
						array( 'icon' => 'id-card', 'label' => 'Trade licence', 'url' => '/services/trade-license/' ),
						array( 'icon' => 'passport', 'label' => 'Visa support', 'url' => '/services/visa-processing/' ),
					),
					array( 'label' => $t( __( 'Text', 'alanfal-core' ) ), 'icon' => aad_f( 'icon', __( 'Icon', 'alanfal-core' ) ), 'url' => $u( __( 'Link', 'alanfal-core' ) ) )
				),
			),
		),
		'cards'         => array(
			'title'  => __( 'Picture cards', 'alanfal-core' ),
			'icon'   => 'eicon-gallery-grid',
			'fields' => array(
				'title' => $a( __( 'Heading', 'alanfal-core' ), 'Help for every kind of client' ),
				'bg'    => $with( 'pale' ),
				'items' => aad_f(
					'repeater',
					__( 'Cards', 'alanfal-core' ),
					array(
						array( 'label' => 'Business Owners', 'image' => $photo . 'business-owners.webp', 'icon' => 'briefcase', 'url' => '/services/trade-license/' ),
						array( 'label' => 'Investors from Abroad', 'image' => $photo . 'investors.webp', 'icon' => 'earth-americas', 'url' => '/countries/' ),
						array( 'label' => 'Expatriates & Families', 'image' => $photo . 'families.webp', 'icon' => 'people-roof', 'url' => '/services/family-visit-visa-documentation/' ),
						array( 'label' => 'New Companies', 'image' => $photo . 'new-companies.webp', 'icon' => 'building', 'url' => '/services/company-formation/' ),
						array( 'label' => 'Employers', 'image' => $photo . 'employers.webp', 'icon' => 'users', 'url' => '/services/amer-tasheel-tadbeer-services/' ),
					),
					array( 'label' => $t( __( 'Text', 'alanfal-core' ) ), 'image' => aad_f( 'image', __( 'Picture (optional)', 'alanfal-core' ) ), 'icon' => aad_f( 'icon', __( 'Icon', 'alanfal-core' ) ), 'url' => $u( __( 'Link', 'alanfal-core' ) ) )
				),
			),
		),
		'events'        => array(
			'title'  => __( 'Events list', 'alanfal-core' ),
			'icon'   => 'eicon-calendar',
			'fields' => array(
				'title'    => $a( __( 'Heading', 'alanfal-core' ), 'Upcoming events & sessions' ),
				'text'     => $a( __( 'Text', 'alanfal-core' ), 'Information sessions and consultations with our team.' ),
				'count'    => aad_f( 'number', __( 'How many', 'alanfal-core' ), 3 ),
				'type'     => aad_f( 'select', __( 'Event type', 'alanfal-core' ), '', $types ),
				'when'     => aad_f( 'select', __( 'Show', 'alanfal-core' ), 'upcoming', array( 'upcoming' => 'Upcoming', 'past' => 'Past' ) ),
				'calendar' => aad_f( 'switch', __( 'Show month calendar', 'alanfal-core' ), '' ),
				'empty'    => $a( __( 'Text when there are no events (empty = hide the whole section)', 'alanfal-core' ), '' ),
				'btn'      => $t( __( 'Button', 'alanfal-core' ), 'Ask for a session' ),
				'btn_url'  => $u( __( 'Button link', 'alanfal-core' ), '/contact/' ),
				'link'     => $t( __( 'Link under the list', 'alanfal-core' ), 'View all events & calendar' ),
				'link_url' => $u( __( 'Link address', 'alanfal-core' ), '/events/' ),
				'bg'       => $with( 'white' ),
			),
		),
		'services_tabs' => array(
			'title'  => __( 'Services slider with filter', 'alanfal-core' ),
			'icon'   => 'eicon-posts-carousel',
			'fields' => array(
				'eyebrow'  => $t( __( 'Small line', 'alanfal-core' ), 'Our services' ),
				'title'    => $a( __( 'Heading', 'alanfal-core' ), 'Prepared. Submitted. Followed up.' ),
				'text'     => $a( __( 'Text', 'alanfal-core' ), 'Everything you need to set up and run a business in the UAE.' ),
				'btn1'     => $t( __( 'Button', 'alanfal-core' ), 'Talk to an advisor' ),
				'btn1_url' => $u( __( 'Button link', 'alanfal-core' ), '/contact/' ),
				'btn2'     => $t( __( 'Second button', 'alanfal-core' ), 'See all services' ),
				'btn2_url' => $u( __( 'Second button link', 'alanfal-core' ), '/services/' ),
				'bg'       => $with( 'pale' ),
			),
		),
		'story'         => array(
			'title'  => __( 'Picture and text', 'alanfal-core' ),
			'icon'   => 'eicon-image-box',
			'fields' => array(
				'eyebrow'   => $t( __( 'Small line', 'alanfal-core' ), 'About the agency' ),
				'title'     => $a( __( 'Heading', 'alanfal-core' ), 'Dubai paperwork handled from first form to final approval' ),
				'lead'      => $a( __( 'Large text', 'alanfal-core' ), 'Every Dubai business deals with several authorities, each with its own forms, portals and deadlines. We prepare the documents, submit them in the right order and follow every transaction until the authority has issued its decision.' ),
				'text'      => $a( __( 'Text', 'alanfal-core' ), 'Our services cover company setup and licence renewals, Ejari registration, notary and attestation, legal typing and translation, insurance, Emirates ID and residence file support. You get one team, itemised fees and a clear status at every step.' ),
				'btn'       => $t( __( 'Link text', 'alanfal-core' ), 'Discover more' ),
				'btn_url'   => $u( __( 'Link', 'alanfal-core' ), '/about/' ),
				'image'     => aad_f( 'image', __( 'Picture', 'alanfal-core' ), $team ),
				'image_alt' => $t( __( 'Picture description', 'alanfal-core' ), 'The Al Anfal Doc team' ),
				'reverse'   => aad_f( 'switch', __( 'Picture on the other side', 'alanfal-core' ), '' ),
				'bg'        => $with( 'white' ),
			),
		),
		'process'       => array(
			'title'  => __( 'How it works', 'alanfal-core' ),
			'icon'   => 'eicon-number-field',
			'fields' => array(
				'eyebrow' => $t( __( 'Small line', 'alanfal-core' ), 'How it works' ),
				'title'   => $a( __( 'Heading', 'alanfal-core' ), "One team follows your file:\n*4 steps, clear status*" ),
				'mark'    => aad_f( 'switch', __( 'Show the logo mark', 'alanfal-core' ), 'yes' ),
				'items'   => aad_f(
					'repeater',
					__( 'Steps', 'alanfal-core' ),
					array(
						array( 'icon' => 'headset', 'label' => 'Consultation', 'text' => 'Tell us your goal and we recommend the best route.' ),
						array( 'icon' => 'file-circle-check', 'label' => 'Documents', 'text' => 'We prepare, check and attest everything required.' ),
						array( 'icon' => 'paper-plane', 'label' => 'Submission', 'text' => 'We submit and follow up with the relevant authorities.' ),
						array( 'icon' => 'stamp', 'label' => 'Approval', 'text' => 'The authority issues its decision and we hand over your licence, permit or cleared documents.' ),
					),
					array( 'label' => $t( __( 'Title', 'alanfal-core' ) ), 'text' => $a( __( 'Text', 'alanfal-core' ) ), 'icon' => aad_f( 'icon', __( 'Icon', 'alanfal-core' ) ) )
				),
				'bg'      => $with( 'cream' ),
			),
		),
		'countries'     => array(
			'title'  => __( 'Countries', 'alanfal-core' ),
			'icon'   => 'eicon-globe',
			'fields' => array(
				'title'  => $a( __( 'Heading', 'alanfal-core' ), 'Investors we help, by country' ),
				'text'   => $a( __( 'Text', 'alanfal-core' ), 'Choose your country to see documents, currency, tax points and the services you are likely to need.' ),
				'count'  => aad_f( 'number', __( 'How many (0 = all)', 'alanfal-core' ), 0 ),
				'layout' => aad_f( 'select', __( 'Layout', 'alanfal-core' ), 'slider', array( 'slider' => 'Slider', 'grid' => 'Cards with text' ) ),
				'bg'     => $with( 'cream' ),
			),
		),
		'services'      => array(
			'title'  => __( 'Services grid', 'alanfal-core' ),
			'icon'   => 'eicon-posts-grid',
			'fields' => array(
				'eyebrow'  => $t( __( 'Small line', 'alanfal-core' ), 'Our services' ),
				'title'    => $a( __( 'Heading', 'alanfal-core' ), 'Explore our services' ),
				'text'     => $a( __( 'Text', 'alanfal-core' ) ),
				'count'    => aad_f( 'number', __( 'How many (0 = all)', 'alanfal-core' ), 0 ),
				'group'    => aad_f( 'select', __( 'Service group', 'alanfal-core' ), '', $groups ),
				'grouped'  => aad_f( 'switch', __( 'Separate heading for each group', 'alanfal-core' ), '' ),
				'link'     => $t( __( 'Link text', 'alanfal-core' ) ),
				'link_url' => $u( __( 'Link', 'alanfal-core' ), '/services/' ),
				'bg'       => $with( 'pale' ),
			),
		),
		'features'      => array(
			'title'  => __( 'Reasons / features', 'alanfal-core' ),
			'icon'   => 'eicon-check-circle',
			'fields' => array(
				'eyebrow'  => $t( __( 'Small line', 'alanfal-core' ), 'Why choose Al Anfal Doc?' ),
				'title'    => $a( __( 'Heading', 'alanfal-core' ), 'Less waiting. Clear answers.' ),
				'text'     => $a( __( 'Text', 'alanfal-core' ), 'Starting a company, renewing a licence or processing a visa in the UAE involves many offices and strict rules. We handle the paperwork and the government follow-up, so you can focus on your business and your family.' ),
				'items'    => aad_f(
					'repeater',
					__( 'Items', 'alanfal-core' ),
					array(
						array( 'icon' => 'shield-halved', 'label' => 'Government-approved process', 'text' => 'Every application follows the official UAE procedures, so your licence, visa or attestation is handled correctly the first time.' ),
						array( 'icon' => 'bolt', 'label' => 'Fast turnaround', 'text' => 'We prepare, check and submit your documents quickly and follow up with the authorities, so you spend less time waiting.' ),
						array( 'icon' => 'hand-holding-dollar', 'label' => 'Clear, upfront pricing', 'text' => 'You get a clear quote before we start. Government fees and our service fee are listed separately, with no hidden costs.' ),
						array( 'icon' => 'user-tie', 'label' => 'A dedicated case manager', 'text' => 'One person looks after your file from start to finish and updates you at every step, so you always know where you stand.' ),
						array( 'icon' => 'language', 'label' => 'Clear help in your language', 'text' => 'Our team explains each requirement in plain English and Arabic, and helps with certified translation when it is needed.' ),
						array( 'icon' => 'headset', 'label' => 'Support after approval', 'text' => 'We stay with you after the approval: renewals, amendments and reminders, so nothing expires unnoticed.' ),
					),
					array( 'label' => $t( __( 'Title', 'alanfal-core' ) ), 'text' => $a( __( 'Text', 'alanfal-core' ) ), 'icon' => aad_f( 'icon', __( 'Icon', 'alanfal-core' ) ) )
				),
				'btn'      => $t( __( 'Link text', 'alanfal-core' ), 'Talk to an advisor' ),
				'btn_url'  => $u( __( 'Link', 'alanfal-core' ), '/contact/' ),
				'columns'  => aad_f( 'select', __( 'Columns', 'alanfal-core' ), '3', array( '2' => '2', '3' => '3', '4' => '4' ) ),
				'bg'       => $with( 'pale' ),
			),
		),
		'duo'           => array(
			'title'  => __( 'Two large links', 'alanfal-core' ),
			'icon'   => 'eicon-call-to-action',
			'fields' => array(
				'title' => $a( __( 'Heading', 'alanfal-core' ), 'Guides for investors' ),
				'sub'   => $t( __( 'Line under the heading', 'alanfal-core' ), 'Read before you decide' ),
				'side'  => $a( __( 'Side heading', 'alanfal-core' ), "Know the documents\nbefore you start." ),
				'text'  => $a( __( 'Side text', 'alanfal-core' ), 'Our guides explain the steps, the papers from your home country and the usual order of approvals in plain words.' ),
				'items' => aad_f(
					'repeater',
					__( 'Links', 'alanfal-core' ),
					array(
						array( 'icon' => 'earth-americas', 'kicker' => 'Country guides', 'label' => "Set up\nfrom your country", 'text' => 'Documents, currency and tax points, country by country.', 'btn' => 'Choose your country', 'url' => '/countries/' ),
						array( 'icon' => 'newspaper', 'kicker' => 'From our blog', 'label' => "Practical\nDubai guides", 'text' => 'Licences, Ejari, attestation and investment explained.', 'btn' => 'Read the guides', 'url' => '/blog/' ),
					),
					array( 'label' => $a( __( 'Title', 'alanfal-core' ) ), 'kicker' => $t( __( 'Small line', 'alanfal-core' ) ), 'text' => $a( __( 'Text', 'alanfal-core' ) ), 'btn' => $t( __( 'Link text', 'alanfal-core' ) ), 'url' => $u( __( 'Link', 'alanfal-core' ) ), 'icon' => aad_f( 'icon', __( 'Icon', 'alanfal-core' ) ), 'image' => aad_f( 'image', __( 'Picture (optional)', 'alanfal-core' ) ) )
				),
				'bg'    => $with( 'cream' ),
			),
		),
		'posts'         => array(
			'title'  => __( 'Latest blog posts', 'alanfal-core' ),
			'icon'   => 'eicon-post-list',
			'fields' => array(
				'eyebrow'  => $t( __( 'Small line', 'alanfal-core' ), 'From the blog' ),
				'title'    => $a( __( 'Heading', 'alanfal-core' ), 'Latest guides' ),
				'count'    => aad_f( 'number', __( 'How many', 'alanfal-core' ), 4 ),
				'category' => $t( __( 'Only this category (slug, optional)', 'alanfal-core' ) ),
				'link'     => $t( __( 'Link text', 'alanfal-core' ), 'See all articles' ),
				'link_url' => $u( __( 'Link', 'alanfal-core' ), '/blog/' ),
				'bg'       => $with( 'white' ),
			),
		),
		'faqs'          => array(
			'title'  => __( 'FAQs', 'alanfal-core' ),
			'icon'   => 'eicon-help-o',
			'fields' => array(
				'title'  => $a( __( 'Heading', 'alanfal-core' ), 'Have questions? Look here' ),
				'text'   => $a( __( 'Text', 'alanfal-core' ), 'Straight answers to the questions we hear most. If yours is not here, our team will be happy to help.' ),
				'source' => aad_f( 'select', __( 'Questions from', 'alanfal-core' ), 'custom', array( 'custom' => 'The list below', 'group' => 'One FAQ group', 'all' => 'All FAQ groups', 'services' => 'Every service' ) ),
				'group'  => aad_f( 'select', __( 'FAQ group', 'alanfal-core' ), '', $fgroup ),
				'items'  => aad_f(
					'repeater',
					__( 'Questions', 'alanfal-core' ),
					array(
						array( 'label' => 'How do I pay for your services?', 'text' => 'Your written quote lists our professional fee and the government fees separately, together with the payment options available for that quote. Government fees are charged in UAE dirhams at the amount the authority sets.' ),
						array( 'label' => 'What is the process once I contact you?', 'text' => 'We review what you need, confirm the steps, documents and fees in writing, prepare and check your file, submit it to the right authority and follow it until the authority issues its decision. You receive copies of every submission.' ),
						array( 'label' => 'Can I update my details or cancel a request?', 'text' => "Contact our team and we will tell you what can be changed at the stage your file has reached. Once an authority has received an application, changes and refunds depend on that authority's rules." ),
						array( 'label' => 'Can you guarantee that my application will be approved?', 'text' => 'No. Every decision is made by the relevant UAE authority. We prepare complete and correct files and follow them up, which reduces avoidable rejections, but approval is never ours to promise.' ),
						array( 'label' => 'How long does company setup or a licence renewal take?', 'text' => "It depends on the activity, the premises and the authority's review. A simple renewal can take a few working days, while a new company with approvals can take several weeks. We give you an estimate for your case before work starts." ),
					),
					array( 'label' => $t( __( 'Question', 'alanfal-core' ) ), 'text' => $a( __( 'Answer', 'alanfal-core' ) ) )
				),
				'bg'     => $with( 'white' ),
			),
		),
		'reviews'       => array(
			'title'  => __( 'Client reviews', 'alanfal-core' ),
			'icon'   => 'eicon-testimonial',
			'fields' => array(
				'title' => $a( __( 'Heading', 'alanfal-core' ), 'Our success stories' ),
				'text'  => $a( __( 'Text', 'alanfal-core' ), 'What our clients say about working with Al Anfal Doc.' ),
				'count' => aad_f( 'number', __( 'How many', 'alanfal-core' ), 6 ),
				'bg'    => $with( 'pale' ),
			),
		),
		'connect'       => array(
			'title'  => __( 'Two contact banners', 'alanfal-core' ),
			'icon'   => 'eicon-banner',
			'fields' => array(
				'items' => aad_f(
					'repeater',
					__( 'Banners', 'alanfal-core' ),
					array(
						array( 'label' => 'Get a free quote.', 'text' => 'We confirm the steps, the documents and the fees before any work starts.', 'btn' => 'Request a quote', 'url' => '/contact/', 'style' => 'cta', 'image' => '' ),
						array( 'label' => "Let's talk.", 'text' => 'Ask our team on WhatsApp during office hours.', 'btn' => 'Open WhatsApp', 'url' => 'whatsapp', 'style' => 'light', 'image' => $team ),
					),
					array( 'label' => $t( __( 'Title', 'alanfal-core' ) ), 'text' => $a( __( 'Text', 'alanfal-core' ) ), 'btn' => $t( __( 'Button', 'alanfal-core' ) ), 'url' => $u( __( 'Link (type whatsapp for a WhatsApp chat)', 'alanfal-core' ) ), 'style' => aad_f( 'select', __( 'Button colour', 'alanfal-core' ), 'cta', array( 'cta' => 'Red', 'light' => 'White', 'primary' => 'Green' ) ), 'image' => aad_f( 'image', __( 'Picture (optional)', 'alanfal-core' ) ) )
				),
			),
		),
		'form'          => array(
			'title'  => __( 'Enquiry form', 'alanfal-core' ),
			'icon'   => 'eicon-form-horizontal',
			'fields' => array(
				'eyebrow' => $t( __( 'Small line', 'alanfal-core' ), 'Consultation' ),
				'title'   => $a( __( 'Heading', 'alanfal-core' ), "Tell us\nwhat you need" ),
				'text'    => $a( __( 'Text', 'alanfal-core' ), 'We will confirm the steps, the documents and the fees before any work starts.' ),
				'mode'    => aad_f( 'select', __( 'Form', 'alanfal-core' ), 'full', array( 'full' => 'Full form', 'quick' => 'Short form' ) ),
				'button'  => $t( __( 'Button', 'alanfal-core' ), 'Send request' ),
				'contact' => aad_f( 'switch', __( 'Show phone, email and opening hours', 'alanfal-core' ), 'yes' ),
				'bg'      => $with( 'cream' ),
			),
		),
		'page_hero'     => array(
			'title'  => __( 'Page heading', 'alanfal-core' ),
			'icon'   => 'eicon-header',
			'fields' => array(
				'eyebrow'   => $t( __( 'Small line', 'alanfal-core' ) ),
				'title'     => $a( __( 'Heading', 'alanfal-core' ), 'Page heading' ),
				'text'      => $a( __( 'Text', 'alanfal-core' ) ),
				'btn1'      => $t( __( 'Button', 'alanfal-core' ) ),
				'btn1_url'  => $u( __( 'Button link', 'alanfal-core' ) ),
				'btn2'      => $t( __( 'Second button', 'alanfal-core' ) ),
				'btn2_url'  => $u( __( 'Second button link', 'alanfal-core' ) ),
				'image'     => aad_f( 'image', __( 'Picture (optional)', 'alanfal-core' ) ),
				'image_alt' => $t( __( 'Picture description', 'alanfal-core' ) ),
				'icon'      => aad_f( 'icon', __( 'Icon (used when there is no picture)', 'alanfal-core' ), 'landmark' ),
			),
		),
		'stats'         => array(
			'title'  => __( 'Numbers', 'alanfal-core' ),
			'icon'   => 'eicon-counter',
			'fields' => array(
				'items' => aad_f(
					'repeater',
					__( 'Numbers', 'alanfal-core' ),
					array(
						array( 'label' => '17', 'text' => 'Core Dubai services' ),
						array( 'label' => '20', 'text' => 'Country guides for investors' ),
						array( 'label' => '2', 'text' => 'Languages for documents: Arabic and English' ),
						array( 'label' => '1', 'text' => 'Team following each file end to end' ),
					),
					array( 'label' => $t( __( 'Number', 'alanfal-core' ) ), 'text' => $t( __( 'Text', 'alanfal-core' ) ) )
				),
			),
		),
		'contact'       => array(
			'title'  => __( 'Contact details', 'alanfal-core' ),
			'icon'   => 'eicon-map-pin',
			'fields' => array(
				'note' => $a( __( 'Text (phone, email and address come from Al Anfal > Settings)', 'alanfal-core' ) ),
			),
		),
		'sitemap'       => array(
			'title'  => __( 'Sitemap (all pages)', 'alanfal-core' ),
			'icon'   => 'eicon-sitemap',
			'fields' => array(
				'title' => $a( __( 'Heading', 'alanfal-core' ) ),
			),
		),
	);
	return $all;
}

/** Default values of a section, plain (used by the no-Elementor output and to fill gaps). */
function aad_section_defaults( $key ) {
	$s   = aad_sections();
	$out = array();
	foreach ( isset( $s[ $key ] ) ? $s[ $key ]['fields'] : array() as $k => $f ) {
		$out[ $k ] = $f['default'];
	}
	return $out;
}

/** Print one section. */
function aad_section( $key, $settings = array() ) {
	$fn = 'aad_sec_' . $key;
	if ( ! function_exists( $fn ) ) {
		return;
	}
	$s = array_merge( aad_section_defaults( $key ), array_intersect_key( (array) $settings, aad_section_defaults( $key ) ) );
	// Elementor leaves out row values that equal the default, so fill them in again.
	foreach ( aad_sections()[ $key ]['fields'] as $k => $f ) {
		if ( 'repeater' === $f['type'] ) {
			$s[ $k ] = array_map(
				function ( $row ) use ( $f ) {
					return array_merge( wp_list_pluck( $f['extra'], 'default' ), (array) $row );
				},
				is_array( $s[ $k ] ) ? $s[ $k ] : array()
			);
		}
	}
	$fn( $s );
}

/** [aad_section name="faqs" title="..."] for use outside Elementor. */
add_shortcode(
	'aad_section',
	function ( $atts ) {
		$atts = (array) $atts;
		ob_start();
		aad_section( isset( $atts['name'] ) ? sanitize_key( $atts['name'] ) : '', $atts );
		return ob_get_clean();
	}
);

function aad_open( $s, $class = '' ) {
	echo '<section class="sec ' . esc_attr( trim( 'sec-' . ( empty( $s['bg'] ) ? 'white' : $s['bg'] ) . ' ' . $class ) ) . '"><div class="wrap">';
}

function aad_head( $s, $side = '' ) {
	if ( empty( $s['title'] ) && empty( $s['eyebrow'] ) ) {
		return;
	}
	echo '<div class="sec-head"><div>';
	echo empty( $s['eyebrow'] ) ? '' : '<p class="eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>';
	echo empty( $s['title'] ) ? '' : '<h2>' . aad_title( $s['title'] ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo empty( $s['text'] ) ? '' : '<p class="sec-intro">' . esc_html( $s['text'] ) . '</p>';
	echo '</div>' . $side . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the aad_* helpers below return escaped markup.

function aad_sec_hero( $s ) {
	echo '<section class="hero"><div class="wrap hero-grid"><div class="hero-copy">';
	echo $s['eyebrow'] ? '<p class="eyebrow eyebrow-line">' . esc_html( $s['eyebrow'] ) . '</p>' : '';
	echo '<h1>' . aad_title( $s['title'] ) . '</h1><p class="lead">' . esc_html( $s['text'] ) . '</p>';
	echo '<div class="actions">' . aad_btn( $s['btn1'], $s['btn1_url'], 'primary' ) . aad_btn( $s['btn2'], $s['btn2_url'], 'outline' ) . '</div></div><div class="hero-art">';
	$video = aad_href( $s['video'] );
	if ( $video ) {
		echo '<div class="hero-media"><video controls playsinline preload="none" poster="' . esc_url( aad_href( $s['image'] ) ) . '" src="' . esc_url( $video ) . '"></video></div>';
	} elseif ( ! isset( $s['scene'] ) || 'yes' === $s['scene'] ) {
		echo '<div class="scene" role="img" aria-label="' . esc_attr( __( 'Dubai skyline with a passport, a stamp and approved documents', 'alanfal-core' ) ) . '"><div class="scene-in"><i class="scene-disc"></i>' . aad_obj( 'city', '', true ) . aad_obj( 'document', '', true ) . aad_obj( 'passport', '', true ) . aad_obj( 'stamp', '', true ) . aad_obj( 'plane', '', true ) . aad_obj( 'key', '', true ) . '</div></div>';
	} else {
		echo '<div class="hero-media">' . aad_img( $s['image'], $s['image_alt'], 'large', true ) . '</div>';
	}
	echo $s['caption'] ? '<p class="hero-cap">' . esc_html( $s['caption'] ) . '</p>' : '';
	if ( $s['items'] ) {
		echo '<ul class="hero-links">';
		foreach ( $s['items'] as $i ) {
			echo '<li><a href="' . esc_url( aad_href( isset( $i['url'] ) ? $i['url'] : '' ) ) . '">' . aad_icon3d( $i['icon'], 34 ) . esc_html( $i['label'] ) . '</a></li>';
		}
		echo '</ul>';
	}
	echo '</div></div></section>';
}

function aad_sec_cards( $s ) {
	aad_open( $s, 'sec-lined sec-people' );
	echo $s['title'] ? '<h2 class="h-small">' . aad_title( $s['title'] ) . '</h2>' : '';
	echo '<ul class="pic-cards">';
	$own = aad_sections()['cards']['fields']['items']['default'];
	foreach ( (array) $s['items'] as $n => $i ) {
		$src = empty( $i['image'] ) || ( is_array( $i['image'] ) && empty( $i['image']['url'] ) ) ? '' : $i['image'];
		if ( ! $src ) {
			// Cards saved before they had pictures get the one that belongs to their name.
			foreach ( $own as $d ) {
				$src = $d['label'] === $i['label'] ? $d['image'] : $src;
			}
		}
		$img = $src ? aad_img( $src, '', 'medium_large' ) : '';
		echo '<li><a href="' . esc_url( aad_href( isset( $i['url'] ) ? $i['url'] : '' ) ) . '">' . ( $img ? '<div class="cover">' . $img . '</div>' : aad_cover_art( $i['icon'], $n ) ) . ( $img ? aad_icon3d( $i['icon'], 76 ) : '' ) . '<span>' . esc_html( $i['label'] ) . '<i class="arr" aria-hidden="true"></i></span></a></li>';
	}
	echo '</ul></div></section>';
}

/** One event line, shared by the list, the home page and the archive. */
function aad_event_row( $p ) {
	$state = aad_event_state( $p->ID );
	$types = get_the_terms( $p, 'aad_event_type' );
	$link  = get_permalink( $p );
	$kind  = implode( ' · ', array_filter( array( $types && ! is_wp_error( $types ) ? $types[0]->name : '', get_post_meta( $p->ID, '_aad_venue', true ) ) ) );
	$label = array(
		'open' => __( 'Register', 'alanfal-core' ),
		'full' => __( 'Fully booked', 'alanfal-core' ),
	);
	$out   = '<article class="event-row" data-day="' . esc_attr( aad_event_time( $p->ID ) ? wp_date( 'Y-m-d', aad_event_time( $p->ID ) ) : '' ) . '"><a class="event-pic" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . aad_cover( $p, 'medium' ) . '</a><div class="event-main">';
	$out  .= $kind ? '<p class="kicker">' . esc_html( $kind ) . '</p>' : '';
	$out  .= '<h3><a href="' . esc_url( $link ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3><p>' . esc_html( wp_trim_words( get_the_excerpt( $p ), 22 ) ) . '</p></div>';
	$out  .= '<div class="event-side"><p class="event-date">' . aad_icon( 'calendar-days' ) . esc_html( aad_event_when( $p->ID ) ) . '</p><div class="event-act">' . aad_btn( __( 'Event details', 'alanfal-core' ), $link, 'link' );
	if ( 'open' === $state ) {
		$out .= '<a class="btn btn-outline btn-sm" href="' . esc_url( $link . '#register' ) . '">' . esc_html( $label['open'] ) . '</a>';
	} elseif ( 'full' === $state ) {
		$out .= '<span class="tag">' . esc_html( $label['full'] ) . '</span>';
	}
	return $out . '</div></div></article>';
}

function aad_sec_events( $s ) {
	$list = aad_events( (int) $s['count'], 'past' === $s['when'] ? 'past' : 'upcoming', $s['type'] );
	if ( ! $list && ! $s['empty'] ) {
		if ( current_user_can( 'edit_posts' ) ) {
			echo '<section class="sec sec-white"><div class="wrap"><p class="admin-note">' . esc_html__( 'Only you see this: the Events section appears here as soon as you add an upcoming event.', 'alanfal-core' ) . ' <a href="' . esc_url( admin_url( 'post-new.php?post_type=aad_event' ) ) . '">' . esc_html__( 'Add an event', 'alanfal-core' ) . '</a></p></div></section>';
		}
		return;
	}
	$cal = 'yes' === $s['calendar'];
	aad_open( $s );
	echo $cal ? '<div class="with-side"><div>' : '';
	aad_head( $s, $s['btn'] ? '<div>' . aad_btn( $s['btn'], $s['btn_url'], 'cta' ) . '</div>' : '' );
	echo '<div class="event-list">';
	foreach ( $list as $p ) {
		echo aad_event_row( $p );
	}
	echo $list ? '' : '<p class="empty">' . esc_html( $s['empty'] ) . '</p>';
	echo '</div>' . aad_btn( $s['link'], $s['link_url'], 'link' );
	if ( $cal ) {
		$days = array();
		foreach ( aad_events( 0, 'all' ) as $p ) {
			$x = aad_event_time( $p->ID );
			if ( $x ) {
				$days[ wp_date( 'Y-m-d', $x ) ][] = array(
					't' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
					'u' => get_permalink( $p ),
				);
			}
		}
		$names = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$names[] = date_i18n( 'D', strtotime( 'Sunday +' . $i . ' days' ) );
		}
		echo '</div><aside class="cal" data-cal="' . esc_attr( wp_json_encode( $days ) ) . '" data-days="' . esc_attr( wp_json_encode( $names ) ) . '" data-today="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" data-locale="' . esc_attr( str_replace( '_', '-', get_locale() ) ) . '"><h3>' . esc_html__( 'Event calendar', 'alanfal-core' ) . '</h3><div class="cal-nav"><button type="button" data-m="-1" aria-label="' . esc_attr__( 'Previous month', 'alanfal-core' ) . '">' . aad_icon( 'arrow-left' ) . '</button><strong aria-live="polite">' . esc_html( wp_date( 'F Y' ) ) . '</strong><button type="button" data-m="1" aria-label="' . esc_attr__( 'Next month', 'alanfal-core' ) . '">' . aad_icon( 'arrow-right' ) . '</button></div><div class="cal-grid"></div><div class="cal-info" aria-live="polite"></div></aside></div>';
	}
	echo '</div></section>';
}

function aad_service_card( $p, $kicker = '' ) {
	return '<article class="card"><a href="' . esc_url( get_permalink( $p ) ) . '">' . aad_cover( $p ) . '<div class="card-body">' . ( $kicker ? '<p class="kicker">' . esc_html( $kicker ) . '</p>' : '' ) . '<h3>' . esc_html( get_the_title( $p ) ) . '</h3><p>' . esc_html( wp_trim_words( get_the_excerpt( $p ), 24 ) ) . '</p><span class="text-link">' . esc_html__( 'Learn more', 'alanfal-core' ) . '<i class="arr" aria-hidden="true"></i></span></div></a></article>';
}

function aad_group_of( $p ) {
	$t = get_the_terms( $p, 'aad_service_group' );
	return $t && ! is_wp_error( $t ) ? $t[0] : null;
}

function aad_service_groups() {
	$t = get_terms(
		array(
			'taxonomy'   => 'aad_service_group',
			'hide_empty' => true,
			'orderby'    => 'term_id',
		)
	);
	return is_array( $t ) ? $t : array();
}

function aad_slider_nav() {
	return '<div class="slide-nav"><button type="button" data-slide="-1" aria-label="' . esc_attr__( 'Previous', 'alanfal-core' ) . '">' . aad_icon( 'arrow-left' ) . '</button><button type="button" data-slide="1" aria-label="' . esc_attr__( 'Next', 'alanfal-core' ) . '">' . aad_icon( 'arrow-right' ) . '</button></div>';
}

function aad_sec_services_tabs( $s ) {
	aad_open( $s );
	aad_head( $s );
	echo '<div class="slider"><div class="slider-bar"><div class="tabs" role="group" aria-label="' . esc_attr__( 'Filter services', 'alanfal-core' ) . '"><button type="button" class="on" data-filter="" aria-pressed="true">' . esc_html__( 'All services', 'alanfal-core' ) . '</button>';
	foreach ( aad_service_groups() as $g ) {
		echo '<button type="button" data-filter="' . esc_attr( $g->slug ) . '" aria-pressed="false">' . esc_html( $g->name ) . '</button>';
	}
	echo '</div>' . aad_slider_nav() . '</div><ul class="track track-3" tabindex="0" aria-label="' . esc_attr__( 'Services', 'alanfal-core' ) . '">';
	foreach ( aad_featured( 'aad_service', 100 ) as $p ) {
		$g = aad_group_of( $p );
		echo '<li data-g="' . esc_attr( $g ? $g->slug : '' ) . '">' . aad_service_card( $p, $g ? $g->name : '' ) . '</li>';
	}
	echo '</ul></div><div class="actions">' . aad_btn( $s['btn1'], $s['btn1_url'], 'primary' ) . aad_btn( $s['btn2'], $s['btn2_url'], 'outline' ) . '</div></div></section>';
}

function aad_sec_story( $s ) {
	aad_open( $s );
	echo '<div class="split' . ( 'yes' === $s['reverse'] ? ' split-rev' : '' ) . '"><figure>' . aad_img( $s['image'], $s['image_alt'] ) . '</figure><div>';
	echo $s['eyebrow'] ? '<p class="eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>' : '';
	echo '<h2>' . aad_title( $s['title'] ) . '</h2>' . ( $s['lead'] ? '<p class="lead">' . esc_html( $s['lead'] ) . '</p>' : '' ) . ( $s['text'] ? '<p>' . nl2br( esc_html( $s['text'] ) ) . '</p>' : '' ) . aad_btn( $s['btn'], $s['btn_url'], 'link' );
	echo '</div></div></div></section>';
}

function aad_sec_process( $s ) {
	aad_open( $s, 'sec-lined' );
	$mark = 'yes' === $s['mark'];
	echo '<div class="method' . ( $mark ? '' : ' method-plain' ) . '">';
	echo $mark ? '<div class="method-mark">' . aad_obj( 'stamp' ) . '</div>' : '';
	echo '<div>' . ( $s['eyebrow'] ? '<p class="eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>' : '' ) . '<h2>' . aad_title( $s['title'] ) . '</h2><ol class="steps">';
	foreach ( (array) $s['items'] as $i ) {
		echo '<li>' . aad_icon3d( $i['icon'], 92 ) . '<div><strong>' . esc_html( $i['label'] ) . '</strong><p>' . esc_html( $i['text'] ) . '</p></div></li>';
	}
	echo '</ol></div></div></div></section>';
}

/** Place of a country on the globe: latitude,longitude. */
function aad_country_spot( $p ) {
	$at = array(
		'united-arab-emirates' => '24,54',
		'canada'               => '56,-106',
		'united-kingdom'       => '54,-2',
		'united-states'        => '39,-98',
		'australia'            => '-25,134',
		'saudi-arabia'         => '24,45',
		'india'                => '22,79',
		'china'                => '35,104',
		'germany'              => '51,10',
		'france'               => '46,2',
		'singapore'            => '1,104',
		'qatar'                => '25,51',
		'oman'                 => '21,56',
		'kuwait'               => '29,48',
		'japan'                => '36,138',
		'south-korea'          => '36,128',
		'italy'                => '42,13',
		'spain'                => '40,-4',
		'netherlands'          => '52,5',
		'switzerland'          => '47,8',
		'south-africa'         => '-29,24',
	);
	return isset( $at[ $p->post_name ] ) ? $at[ $p->post_name ] : '';
}

function aad_sec_countries( $s ) {
	$list = aad_featured( 'aad_country', $s['count'] ? $s['count'] : 200 );
	if ( ! $list ) {
		return;
	}
	$globe = 'slider' === $s['layout'];
	aad_open( $s, $globe ? 'sec-globe' : '' );
	echo $globe ? '<div class="globe-split"><div class="globe" data-globe="' . esc_attr( implode( ' ', array_filter( array_map( 'aad_country_spot', $list ) ) ) ) . '"><canvas width="520" height="520" aria-hidden="true"></canvas></div>' : '';
	echo '<div class="slider">';
	aad_head( $s );
	echo $globe ? '<ul class="flag-grid" aria-label="' . esc_attr__( 'Countries', 'alanfal-core' ) . '">' : '<ul class="grid grid-3">';
	foreach ( $list as $p ) {
		if ( 'slider' === $s['layout'] ) {
			echo '<li><a class="flag-card" data-spot="' . esc_attr( aad_country_spot( $p ) ) . '" href="' . esc_url( get_permalink( $p ) ) . '">' . aad_flag( $p->ID, 40 ) . '<span>' . esc_html( get_the_title( $p ) ) . '</span></a></li>';
		} else {
			echo '<li><a class="country-card" href="' . esc_url( get_permalink( $p ) ) . '">' . aad_flag( $p->ID, 48 ) . '<h3>' . esc_html( get_the_title( $p ) ) . '</h3><p>' . esc_html( wp_trim_words( get_the_excerpt( $p ), 22 ) ) . '</p><span class="text-link">' . esc_html__( 'Open the guide', 'alanfal-core' ) . '<i class="arr" aria-hidden="true"></i></span></a></li>';
		}
	}
	echo '</ul></div>' . ( $globe ? '</div>' : '' ) . '</div></section>';
}

function aad_sec_services( $s ) {
	aad_open( $s );
	aad_head( $s, $s['link'] ? '<div>' . aad_btn( $s['link'], $s['link_url'], 'link' ) . '</div>' : '' );
	$list = aad_featured( 'aad_service', 200 );
	$sets = array( '' => $list );
	if ( $s['group'] || 'yes' === $s['grouped'] ) {
		$sets = array();
		foreach ( $list as $p ) {
			$g = aad_group_of( $p );
			if ( $s['group'] && ( ! $g || $g->slug !== $s['group'] ) ) {
				continue;
			}
			$sets[ $g ? $g->name : __( 'More services', 'alanfal-core' ) ][] = $p;
		}
	}
	$left = (int) $s['count'] ? (int) $s['count'] : 1000;
	foreach ( $sets as $name => $items ) {
		$items = array_slice( $items, 0, $left );
		$left -= count( $items );
		if ( ! $items ) {
			continue;
		}
		echo 'yes' === $s['grouped'] ? '<h3 class="group-title">' . esc_html( $name ) . '</h3>' : '';
		echo '<div class="grid grid-3">';
		foreach ( $items as $p ) {
			$g = aad_group_of( $p );
			echo aad_service_card( $p, $g ? $g->name : '' );
		}
		echo '</div>';
	}
	echo '</div></section>';
}

function aad_sec_features( $s ) {
	aad_open( $s );
	aad_head( $s, $s['btn'] ? '<div>' . aad_btn( $s['btn'], $s['btn_url'], 'link' ) . '</div>' : '' );
	echo '<ul class="grid grid-' . (int) $s['columns'] . '">';
	foreach ( (array) $s['items'] as $i ) {
		echo '<li class="feature">' . aad_icon3d( $i['icon'], 84 ) . '<div><h3>' . esc_html( $i['label'] ) . '</h3><p>' . esc_html( $i['text'] ) . '</p></div></li>';
	}
	echo '</ul></div></section>';
}

function aad_sec_duo( $s ) {
	aad_open( $s );
	echo '<div class="duo-head"><div class="duo-id"><img src="' . esc_url( AAD_URL . 'assets/img/mark.webp' ) . '" alt="" width="72" height="80" loading="lazy"><div><h2>' . aad_title( $s['title'] ) . '</h2><p>' . esc_html( $s['sub'] ) . '</p></div></div><div class="duo-side"><h3>' . aad_title( $s['side'] ) . '</h3><p>' . esc_html( $s['text'] ) . '</p></div></div><div class="duo">';
	foreach ( (array) $s['items'] as $n => $i ) {
		$img = empty( $i['image'] ) ? '' : aad_img( $i['image'], '', 'medium_large' );
		echo '<a href="' . esc_url( aad_href( isset( $i['url'] ) ? $i['url'] : '' ) ) . '">' . ( $img ? '<div class="cover">' . $img . '</div>' : aad_cover_art( $i['icon'], $n + 1 ) ) . '<div class="duo-body"><p class="kicker">' . esc_html( $i['kicker'] ) . '</p><h3>' . aad_title( $i['label'] ) . '</h3><p>' . esc_html( $i['text'] ) . '</p><span class="duo-link">' . esc_html( $i['btn'] ) . '<i class="arr" aria-hidden="true"></i></span></div></a>';
	}
	echo '</div></div></section>';
}

function aad_post_card( $p ) {
	$c = get_the_category( $p->ID );
	return '<article class="card card-post"><a href="' . esc_url( get_permalink( $p ) ) . '">' . aad_cover( $p ) . '<div class="card-body"><h3>' . esc_html( get_the_title( $p ) ) . '</h3><p class="kicker">' . esc_html( $c ? $c[0]->name : '' ) . '</p></div></a></article>';
}

function aad_sec_posts( $s ) {
	$list = get_posts(
		array(
			'numberposts'   => max( 1, (int) $s['count'] ),
			'category_name' => $s['category'],
		)
	);
	if ( ! $list ) {
		return;
	}
	aad_prime_covers( $list );
	aad_open( $s );
	aad_head( $s, $s['link'] ? '<div>' . aad_btn( $s['link'], $s['link_url'], 'link' ) . '</div>' : '' );
	echo '<div class="grid grid-4">';
	foreach ( $list as $p ) {
		echo aad_post_card( $p );
	}
	echo '</div></div></section>';
}

/** Accordion. $rows: list of question / answer. */
function aad_accordion( $rows ) {
	$h = '<div class="acc">';
	foreach ( $rows as $r ) {
		$h .= '<details><summary>' . esc_html( $r['question'] ) . aad_icon( 'chevron-down' ) . '</summary><div>' . wpautop( wp_kses_post( $r['answer'] ) ) . '</div></details>';
	}
	return $h . '</div>';
}

/** Group name => rows, for the FAQs section and its search-engine markup. */
function aad_faq_sets( $s ) {
	$sets = array();
	if ( 'custom' === $s['source'] ) {
		foreach ( (array) $s['items'] as $i ) {
			$sets[''][] = array(
				'question' => $i['label'],
				'answer'   => $i['text'],
			);
		}
	} elseif ( 'services' === $s['source'] ) {
		foreach ( aad_featured( 'aad_service', 200 ) as $p ) {
			$f = aad_list( $p->ID, '_aad_faqs' );
			if ( $f ) {
				$sets[ get_the_title( $p ) ] = $f;
			}
		}
	} else {
		$terms = get_terms(
			array(
				'taxonomy' => 'aad_faq_group',
				'orderby'  => 'term_id',
				'slug'     => 'group' === $s['source'] ? $s['group'] : '',
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			foreach ( aad_posts(
				'aad_faq',
				array(
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					'tax_query' => array(
						array(
							'taxonomy' => 'aad_faq_group',
							'terms'    => $t->term_id,
						),
					),
				)
			) as $p ) {
				$sets[ $t->name ][] = array(
					'question' => $p->post_title,
					'answer'   => $p->post_content,
				);
			}
		}
	}
	return $sets;
}

function aad_sec_faqs( $s ) {
	$sets = aad_faq_sets( $s );
	if ( ! $sets ) {
		return;
	}
	aad_open( $s, 'sec-faq' );
	aad_head( $s );
	foreach ( $sets as $name => $rows ) {
		echo $name && 'group' !== $s['source'] ? '<h3 class="group-title">' . esc_html( $name ) . '</h3>' : '';
		echo aad_accordion( $rows );
	}
	echo '</div></section>';
}

/** Stands in the place of the reviews until the first one is published: what every client can count on. */
function aad_promise( $s ) {
	aad_open( $s );
	aad_head(
		array(
			'eyebrow' => __( 'Our promise', 'alanfal-core' ),
			'title'   => __( 'What you can count on', 'alanfal-core' ),
			'text'    => __( 'Three things we do for every client, whatever the size of the file.', 'alanfal-core' ),
		)
	);
	echo '<ul class="grid grid-3">';
	foreach ( array(
		array( 'wallet', __( 'Fees before we start', 'alanfal-core' ), __( 'You get the fees in writing before any work starts, so you can decide in peace.', 'alanfal-core' ) ),
		array( 'list-check', __( 'One complete checklist', 'alanfal-core' ), __( 'We tell you at the beginning which documents your file needs and check them before submission.', 'alanfal-core' ) ),
		array( 'comments', __( 'News at every step', 'alanfal-core' ), __( 'We follow your file with the authorities and tell you where it stands at each stage.', 'alanfal-core' ) ),
	) as $i ) {
		echo '<li class="feature">' . aad_icon3d( $i[0], 84 ) . '<div><h3>' . esc_html( $i[1] ) . '</h3><p>' . esc_html( $i[2] ) . '</p></div></li>';
	}
	echo '</ul>';
	if ( current_user_can( 'edit_posts' ) ) {
		echo '<p class="admin-note" style="margin-top:24px" translate="no">' . esc_html__( 'Only you see this note: when you publish the first client review, the reviews take the place of this section.', 'alanfal-core' ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=aad_review' ) ) . '">' . esc_html__( 'Open the reviews', 'alanfal-core' ) . '</a></p>';
	}
	echo '</div></section>';
}

function aad_sec_reviews( $s ) {
	$list = array_slice( aad_posts( 'aad_review' ), 0, max( 1, (int) $s['count'] ) );
	if ( ! $list ) {
		aad_promise( $s );
		return;
	}
	aad_open( $s );
	aad_head( $s );
	echo '<div class="grid grid-3">';
	foreach ( $list as $p ) {
		$n = min( 5, max( 1, (int) get_post_meta( $p->ID, '_aad_rating', true ) ? (int) get_post_meta( $p->ID, '_aad_rating', true ) : 5 ) );
		/* translators: %d: number of stars. */
		echo '<figure class="review"><p class="stars" role="img" aria-label="' . esc_attr( sprintf( __( '%d out of 5 stars', 'alanfal-core' ), $n ) ) . '">' . str_repeat( aad_icon( 'star' ), $n ) . '</p><blockquote>' . wpautop( esc_html( wp_strip_all_tags( $p->post_content ) ) ) . '</blockquote><figcaption>' . get_the_post_thumbnail( $p, 'thumbnail' ) . '<span><strong>' . esc_html( $p->post_title ) . '</strong>' . esc_html( get_post_meta( $p->ID, '_aad_role', true ) ) . '</span></figcaption></figure>';
	}
	echo '</div></div></section>';
}

function aad_sec_connect( $s ) {
	$own = array( 'free-quote', 'whatsapp' );
	echo '<section class="connect"><div class="connect-grid">';
	foreach ( array_values( (array) $s['items'] ) as $n => $i ) {
		$src = empty( $i['image'] ) || ( is_array( $i['image'] ) && empty( $i['image']['url'] ) ) || false !== strpos( aad_href( $i['image'] ), 'hero-team.webp' ) ? AAD_URL . 'assets/photos/' . $own[ $n % 2 ] . '.webp' : $i['image'];
		echo '<div class="connect-card"><div class="connect-pic">' . aad_img( $src, '', 'large' ) . '</div>' . aad_obj( $n % 2 ? 'chat' : 'document' ) . '<div class="connect-body"><div><h2>' . aad_title( $i['label'] ) . '</h2><p>' . esc_html( $i['text'] ) . '</p></div>' . aad_btn( $i['btn'], $i['url'], 'light' ) . '</div></div>';
	}
	echo '</div></section>';
}

function aad_contact_list() {
	$h = '<ul class="contact-list">';
	if ( aad_wa_link() ) {
		$h .= '<li>' . aad_icon( 'whatsapp' ) . '<a href="' . esc_url( aad_wa_link() ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( 'WhatsApp ' . aad_wa_show() ) . '"><bdi dir="ltr">' . esc_html( aad_wa_show() ) . '</bdi></a></li>';
	}
	if ( aad_opt( 'email' ) ) {
		$h .= '<li>' . aad_icon( 'envelope' ) . '<a href="' . esc_url( 'mailto:' . aad_opt( 'email' ) ) . '">' . esc_html( aad_opt( 'email' ) ) . '</a></li>';
	}
	if ( aad_opt( 'address' ) ) {
		$h .= '<li>' . aad_icon( 'location-dot' ) . '<span>' . esc_html( aad_opt( 'address' ) ) . '</span></li>';
	}
	if ( aad_opt( 'hours' ) ) {
		$h .= '<li>' . aad_icon( 'clock' ) . '<span>' . nl2br( esc_html( aad_opt( 'hours' ) ) ) . '</span></li>';
	}
	return $h . '</ul>';
}

function aad_sec_form( $s ) {
	aad_open( $s, 'sec-form' );
	echo '<div class="form-split" id="enquiry"><div>' . ( $s['eyebrow'] ? '<p class="eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>' : '' ) . '<h2>' . aad_title( $s['title'] ) . '</h2>' . ( $s['text'] ? '<p class="lead">' . esc_html( $s['text'] ) . '</p>' : '' ) . ( 'yes' === $s['contact'] ? aad_contact_list() : '' ) . '</div><div class="form-box">';
	echo aad_form(
		array(
			'fields' => $s['mode'],
			'button' => $s['button'],
		)
	);
	echo '</div></div></div></section>';
}

/** Picture at the top of a page with a 3D object in front of it; without a picture the object stands alone. */
function aad_art3( $picture, $obj ) {
	$picture = trim( $picture );
	return '<div class="art3' . ( $picture ? '' : ' art3-solo' ) . '"><div class="art3-in"><i class="scene-disc"></i>' . $picture . aad_obj( $obj, '', ! $picture ) . '</div></div>';
}

function aad_sec_page_hero( $s ) {
	$img = empty( $s['image'] ) ? '' : aad_img( $s['image'], $s['image_alt'], 'large', true );
	echo '<section class="page-hero"><div class="wrap"><div>' . ( $s['eyebrow'] ? '<p class="eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>' : '' ) . '<h1>' . aad_title( $s['title'] ) . '</h1>' . ( $s['text'] ? '<p class="lead">' . esc_html( $s['text'] ) . '</p>' : '' );
	$b = aad_btn( $s['btn1'], $s['btn1_url'], 'primary' ) . aad_btn( $s['btn2'], $s['btn2_url'], 'outline' );
	echo $b ? '<div class="actions">' . $b . '</div>' : '';
	echo '</div><div class="page-hero-art">' . aad_art3( $img ? '<div class="cover">' . $img . '</div>' : '', aad_obj_for( $s['icon'] ) ) . '</div></div></section>';
}

function aad_sec_stats( $s ) {
	echo '<section class="stats"><div class="wrap"><ul>';
	foreach ( (array) $s['items'] as $i ) {
		echo '<li><strong>' . esc_html( $i['label'] ) . '</strong><span>' . esc_html( $i['text'] ) . '</span></li>';
	}
	echo '</ul></div></section>';
}

function aad_sec_contact( $s ) {
	echo '<section class="sec sec-white sec-slim"><div class="wrap">' . ( $s['note'] ? '<p class="sec-intro">' . esc_html( $s['note'] ) . '</p>' : '' ) . '<div class="contact-cards">' . aad_contact_list() . '</div></div></section>';
}

function aad_sec_sitemap( $s ) {
	aad_open( array( 'bg' => 'white' ) );
	echo $s['title'] ? '<h2>' . aad_title( $s['title'] ) . '</h2>' : '';
	echo '<div class="sitemap">';
	$link = function ( $p, $title = '' ) {
		return '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $title ? $title : get_the_title( $p ) ) . '</a></li>';
	};
	echo '<div><h2>' . esc_html__( 'Pages', 'alanfal-core' ) . '</h2><ul>';
	foreach ( aad_posts( 'page' ) as $p ) {
		echo get_post_meta( $p->ID, '_aad_noindex', true ) ? '' : $link( $p );
	}
	echo '</ul></div>';
	foreach ( array(
		'aad_service' => __( 'Services', 'alanfal-core' ),
		'aad_country' => __( 'Countries', 'alanfal-core' ),
		'aad_region'  => __( 'Regions', 'alanfal-core' ),
	) as $type => $name ) {
		echo '<div><h2>' . esc_html( $name ) . '</h2><ul>';
		foreach ( aad_posts( $type ) as $p ) {
			echo $link( $p );
		}
		echo '</ul></div>';
	}
	$by = array();
	foreach ( aad_posts( 'aad_landing', array( 'numberposts' => 2000 ) ) as $p ) {
		$by[ get_post_meta( $p->ID, '_aad_service', true ) ][] = $p;
	}
	foreach ( $by as $slug => $items ) {
		$sv = aad_by_slug( 'aad_service', $slug );
		echo '<details><summary>' . esc_html( $sv ? $sv->post_title : $slug ) . ' (' . count( $items ) . ')</summary><ul>';
		foreach ( $items as $p ) {
			echo $link( $p );
		}
		echo '</ul></details>';
	}
	echo '<details open><summary>' . esc_html__( 'Blog', 'alanfal-core' ) . '</summary><ul>';
	foreach ( get_posts( array( 'numberposts' => 500 ) ) as $p ) {
		echo $link( $p );
	}
	echo '</ul></details></div></div></section>';
}
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
