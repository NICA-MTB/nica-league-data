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

$events_url = (string) get_option( 'nld_events_url', '' );

while ( have_posts() ) :
	the_post();
	$e          = NLD_Fields::record( get_the_ID() );
	$loc        = NLD_Pages::location_data( $e );
	$dates      = NLD_Util::format_dates( $e['start_date'], $e['end_date'] );
	$where      = NLD_Pages::where( $e );
	$maps_link  = NLD_Pages::maps_link( $e );
	$maps_embed = NLD_Pages::maps_embed( $e );
	$buttons    = NLD_Pages::buttons_html( $e );
	$content    = trim( $e['content'] );
	$hero_style = '' !== $e['image'] ? ' style="background-image:url(' . esc_url( $e['image_full'] ) . ')"' : '';
	?>
	<main class="nld-single">
		<header class="nld-hero<?php echo '' !== $e['image'] ? ' nld-hero--image' : ''; ?>"<?php echo $hero_style; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<div class="nld-hero__inner">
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
			</div>
		</header>

		<div class="nld-single__wrap">
			<?php if ( '' !== $events_url ) : ?>
				<div class="nld-back"><a href="<?php echo esc_url( $events_url ); ?>">&larr; All events</a></div>
			<?php endif; ?>

			<?php if ( '' !== $buttons ) : ?>
				<div class="nld-actions"><?php echo $buttons; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>

			<div class="nld-single__grid">
				<div class="nld-single__main">
					<?php if ( '' !== $content ) : ?>
						<h2 class="nld-h2">About this event</h2>
						<div class="nld-description"><?php echo apply_filters( 'the_content', $content ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<?php endif; ?>
				</div>

				<aside class="nld-single__side">
					<div class="nld-panel">
						<?php if ( '' !== $dates ) : ?>
							<div class="nld-fact">
								<div class="nld-fact__label"><?php echo NLD_Pages::icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Date</div>
								<div class="nld-fact__value"><?php echo esc_html( $dates ); ?></div>
							</div>
						<?php endif; ?>
						<div class="nld-fact">
							<div class="nld-fact__label"><?php echo NLD_Pages::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Location</div>
							<div class="nld-fact__value">
								<?php if ( '' !== $where ) : ?>
									<?php if ( '' !== $loc['venue'] ) : ?>
										<strong><?php echo esc_html( $loc['venue'] ); ?></strong><br />
									<?php endif; ?>
									<?php echo esc_html( $loc['address'] ); ?>
									<?php if ( '' !== $maps_link ) : ?>
										<br /><a href="<?php echo esc_url( $maps_link ); ?>" target="_blank" rel="noopener noreferrer">Get directions</a>
									<?php endif; ?>
								<?php else : ?>
									<span class="nld-tbd">Location TBD</span>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<?php if ( '' !== $maps_embed ) : ?>
						<div class="nld-map">
							<iframe title="<?php echo esc_attr( 'Map of ' . ( '' !== $loc['venue'] ? $loc['venue'] : $loc['address'] ) ); ?>" src="<?php echo esc_url( $maps_embed ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
							<?php echo NLD_Pages::location_details_html( $e ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
					<?php endif; ?>

					<button type="button" class="nld-btn nld-btn--ghost nld-share-wide" data-nld-share data-url="<?php echo esc_url( get_permalink() ); ?>" data-title="<?php echo esc_attr( $e['name'] ); ?>">
						<?php echo NLD_Pages::icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Share this event
					</button>
				</aside>
			</div>
		</div>
	</main>
	<?php
endwhile;

NLD_Pages::page_close();