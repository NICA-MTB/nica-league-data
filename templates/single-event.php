<?php
/**
 * Event page. Copy to your-theme/nica-league-data/single-event.php to customise.
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

NLD_Pages::page_open();

$events_slug = NLD_Admin::event_slug();
$series_url  = home_url( '/' . $events_slug . '/' );
$series_label = 'Events Calendar';
$series_page  = get_page_by_path( $events_slug ); // a page whose URL matches the slug, e.g. /events/
if ( ! $series_page ) {
	// otherwise use the "All events page" from League Data settings, if one is set
	$all_events_url = (string) get_option( 'nld_events_url', '' );
	$series_id      = '' !== $all_events_url ? url_to_postid( $all_events_url ) : 0;
	$series_page    = $series_id ? get_post( $series_id ) : null;
}
if ( $series_page && 'publish' === $series_page->post_status && '' !== trim( get_the_title( $series_page ) ) ) {
	$series_label = get_the_title( $series_page );
}
$events_url  = (string) get_option( 'nld_events_url', '' );
if ( '' === $events_url ) {
	$events_url = $series_url;
}

while ( have_posts() ) :
	the_post();
	$post_id     = get_the_ID();
	$e           = NLD_Fields::record( $post_id );
	$loc         = NLD_Pages::location_data( $e );
	$dates       = NLD_Util::format_dates( $e['start_date'], $e['end_date'] );
	$where       = NLD_Pages::where( $e );
	$maps_link   = NLD_Pages::maps_link( $e );
	$maps_embed  = NLD_Pages::maps_embed( $e );
	$buttons     = NLD_Pages::buttons_html( $e );
	$content     = trim( $e['content'] );
	$hero_style  = '' !== $e['image'] ? ' style="background-image:url(' . esc_url( $e['image_full'] ) . ')"' : '';
	$sticker_url = (string) get_post_meta( $post_id, '_event_sticker_url', true );
	if ( '' === $sticker_url && ! empty( $e['sticker'] ) ) {
		$sticker_url = (string) $e['sticker'];
	}

	$has_desc = '' !== $content;

	$city_state_parts = array_filter(
		array(
			isset( $loc['city'] ) ? trim( (string) $loc['city'] ) : '',
			isset( $loc['state'] ) ? trim( (string) $loc['state'] ) : '',
		)
	);
	$venue_city_state = implode( ', ', $city_state_parts );
	if ( '' === $venue_city_state && ! empty( $loc['address'] ) ) {
		$venue_city_state = (string) $loc['address'];
	}
	?>
	<?php
	// The map block, built once: it sits in the sidebar when there is a description, and fills the main column when there is not.
	ob_start();
	if ( '' !== $maps_embed ) :
		?>
		<div class="nld-map nld-side-map-box">
			<div class="nld-map-embed-container">
				<iframe title="<?php echo esc_attr( 'Map of ' . ( '' !== $loc['venue'] ? $loc['venue'] : $loc['address'] ) ); ?>" src="<?php echo esc_url( $maps_embed ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
			</div>
			<?php echo NLD_Pages::location_details_html( $e ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( '' !== $maps_link ) : ?>
				<a href="<?php echo esc_url( $maps_link ); ?>" target="_blank" rel="noopener noreferrer" class="nld-map-btn">Open in Maps</a>
			<?php endif; ?>
		</div>
		<?php
	endif;
	$map_html = ob_get_clean();
	?>
	<main class="nld-single<?php echo $has_desc ? '' : ' nld-single--nodesc'; ?>">
		<header class="nld-hero<?php echo '' !== $e['image'] ? ' nld-hero--image' : ''; ?><?php echo '' !== $sticker_url ? ' nld-hero--has-sticker' : ''; ?>"<?php echo $hero_style; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<div class="nld-hero__inner nld-hero__content">
				<?php if ( '' !== $e['event_type'] ) : ?>
					<span class="nld-badge nld-badge--hero"><?php echo esc_html( $e['event_type'] ); ?></span>
				<?php endif; ?>
				<h1 class="nld-hero__title"><?php echo esc_html( $e['name'] ); ?></h1>
				<?php if ( '' !== $dates ) : ?>
					<div class="nld-hero__meta"><?php echo NLD_Pages::icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php echo esc_html( $dates ); ?></span></div>
				<?php endif; ?>
				<div class="nld-hero__meta"><?php echo NLD_Pages::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php echo esc_html( '' !== $where ? ( '' !== $loc['venue'] ? $loc['venue'] : $loc['address'] ) : 'Location TBD' ); ?></span></div>
				<?php if ( '' !== $where && '' !== $loc['venue'] && '' !== $loc['address'] ) : ?>
					<div class="nld-hero__address"><?php echo esc_html( $loc['address'] ); ?></div>
				<?php endif; ?>
				<?php if ( '' !== $buttons ) : ?>
					<div class="nld-hero__actions"><?php echo $buttons; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
			</div>

			<?php if ( '' !== $sticker_url ) : ?>
				<div class="nld-hero__sticker">
					<img src="<?php echo esc_url( $sticker_url ); ?>" alt="<?php echo esc_attr( $e['name'] . ' sticker' ); ?>" loading="lazy" />
				</div>
			<?php endif; ?>
		</header>

		<div class="nld-breadcrumbs-bar">
			<div class="nld-breadcrumbs">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> &gt;
				<a href="<?php echo esc_url( $series_url ); ?>"><?php echo esc_html( $series_label ); ?></a> &gt;
				<span><?php echo esc_html( $e['name'] ); ?></span>
			</div>
		</div>

		<div class="nld-single__wrap">
			<div class="nld-single__grid">
				<div class="nld-single__main">
					<?php if ( $has_desc ) : ?>
						<h2 class="nld-h2">About this event</h2>
					<?php endif; ?>
					<?php if ( $has_desc ) : ?>
						<div class="nld-description">
							<?php echo apply_filters( 'the_content', $content ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
					<?php else : ?>
						<div class="nld-description nld-placeholder-box">
							<p class="nld-placeholder-text"><strong>Details coming soon.</strong> The schedule and description have not been added yet.</p>
						</div>
						<?php echo $map_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php endif; ?>
				</div>

				<aside class="nld-single__side nld-single__sidebar">
					<div class="nld-panel nld-side-box">
						<?php if ( '' !== $dates ) : ?>
							<div class="nld-fact nld-side-box__section">
								<div class="nld-fact__label nld-side-box__label"><?php echo NLD_Pages::icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Date</div>
								<div class="nld-fact__value nld-side-box__val"><?php echo esc_html( $dates ); ?></div>
							</div>
						<?php endif; ?>
						<div class="nld-fact nld-side-box__section">
							<div class="nld-fact__label nld-side-box__label"><?php echo NLD_Pages::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Location</div>
							<div class="nld-fact__value nld-side-box__val">
								<?php if ( '' !== $where ) : ?>
									<?php if ( '' !== $loc['venue'] ) : ?>
										<strong><?php echo esc_html( $loc['venue'] ); ?></strong><br />
									<?php endif; ?>
									<?php echo esc_html( $venue_city_state ); ?>
									<?php if ( '' !== $maps_link ) : ?>
										<br /><a href="<?php echo esc_url( $maps_link ); ?>" target="_blank" rel="noopener noreferrer" class="nld-side-link">Get directions</a>
									<?php endif; ?>
								<?php else : ?>
									<span class="nld-tbd">Location TBD</span>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<?php if ( $has_desc ) { echo $map_html; // phpcs:ignore WordPress.Security.EscapeOutput
					} ?>

					<div class="nld-share-box">
						<button type="button" class="nld-btn nld-btn--ghost nld-share-wide nld-share-trigger" data-nld-share data-url="<?php echo esc_url( get_permalink( $post_id ) ); ?>" data-title="<?php echo esc_attr( $e['name'] ); ?>">
							<?php echo NLD_Pages::icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Share this event
						</button>
					</div>
				</aside>
			</div>
		</div>
	</main>
	<?php
endwhile;

NLD_Pages::page_close();