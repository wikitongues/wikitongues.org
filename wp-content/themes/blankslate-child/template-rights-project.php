<?php
/**
 * Template Name: Language Rights project
 *
 * The project page for the Report on the Global State of Language Rights, at
 * /language-rights/: the front door for first-time visitors (plan 2.2,
 * "Project page before the announcement"). Blocks in order: hero, why (the
 * page content, columns, numbers), what comes next (the contact sheet, until
 * a release is imported), who is behind it, questions, the donate band and
 * the publication schedule. The methodology lives on the hub.
 *
 * Each block is edited in the ACF group "Template: Language Rights project";
 * an empty field hides its block. The announcement date, the white paper link
 * and the schedule come from the imported release.
 */
get_header();

$wt_front        = wt_rights_front_matter();
$wt_announcement = (array) ( $wt_front['announcement'] ?? array() );
$wt_announced_on = (string) ( $wt_announcement['release_date'] ?? '' );
$wt_paper_url    = (string) ( $wt_announcement['paper_url'] ?? '' );
$wt_has_schedule = (bool) wt_rights_regions();
$wt_page         = wt_rights_project_fields( (int) get_queried_object_id() );
$wt_deck         = '' !== $wt_page['deck'] ? $wt_page['deck'] : (string) ( $wt_front['summary'] ?? '' );
$wt_show_sheet   = ! $wt_has_schedule && $wt_page['frames'];

$wt_toc = array( 'about' => 'About the project' );
if ( '' !== $wt_paper_url ) {
	$wt_toc['paper'] = 'White paper';
}
if ( $wt_show_sheet ) {
	$wt_toc['next'] = 'What comes next';
}
if ( $wt_page['people'] ) {
	$wt_toc['people'] = 'Who is behind it';
}
if ( $wt_page['faqs'] ) {
	$wt_toc['questions'] = 'Questions';
}
$wt_toc['support'] = 'Support the project';
if ( $wt_has_schedule ) {
	$wt_toc['releases'] = 'Release schedule';
}

$wt_heading = static function ( string $kicker, string $heading ): void {
	if ( '' !== $kicker ) {
		echo '<p class="wt-rights__kicker">' . esc_html( $kicker ) . '</p>';
	}
	if ( '' !== $heading ) {
		echo '<h2>' . esc_html( $heading ) . '</h2>';
	}
};
?>
<main class="wt-rights wt-rights--project">
	<header class="wt-rights__hero">
		<div class="wt-rights__wrap">
			<p class="wt-rights__kicker"><?php echo esc_html( '' !== $wt_announced_on ? 'Project announcement · ' . wp_date( 'F j, Y', (int) strtotime( $wt_announced_on . ' 12:00:00' ) ) : 'Wikitongues · First edition' ); ?></p>
			<h1>The Global State of Language Rights</h1>
			<?php if ( '' !== $wt_deck ) : ?>
				<p class="wt-rights__deck"><?php echo esc_html( $wt_deck ); ?></p>
			<?php endif; ?>
			<p><?php echo wt_rights_updates_button( 'project', $wt_page['signup_label'], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function. ?></p>
		</div>
	</header>

	<?php get_template_part( 'modules/rights/jumpnav', null, array( 'links' => $wt_toc ) ); ?>

	<section id="about" class="wt-rights__section">
		<div class="wt-rights__wrap">
			<?php $wt_heading( $wt_page['why_kicker'], '' ); ?>
			<div class="wt-rights__intro wt_prose">
				<?php
				while ( have_posts() ) {
					the_post();
					the_content();
				}
				?>
			</div>
			<?php if ( $wt_page['columns'] ) : ?>
				<div class="wt-rights__why">
					<?php foreach ( $wt_page['columns'] as $wt_column ) : ?>
						<div>
							<?php if ( '' !== $wt_column['label'] ) : ?>
								<p class="wt-rights__why-label"><?php echo esc_html( $wt_column['label'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $wt_column['title'] ) : ?>
								<h3><?php echo esc_html( $wt_column['title'] ); ?></h3>
							<?php endif; ?>
							<?php echo wp_kses_post( wpautop( $wt_column['text'] ) ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $wt_page['stats'] ) : ?>
				<dl class="wt-rights__figures">
					<?php foreach ( $wt_page['stats'] as $wt_stat ) : ?>
						<div>
							<dt><?php echo esc_html( $wt_stat['value'] ); ?></dt>
							<dd><?php echo esc_html( $wt_stat['label'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
			<?php if ( '' !== $wt_paper_url ) : ?>
				<p id="paper"><a class="wt-rights__hero-link" href="<?php echo esc_url( $wt_paper_url ); ?>" data-rights-paper="project">Read the white paper (PDF)</a></p>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $wt_show_sheet ) : ?>
		<section id="next" class="wt-rights__section wt-rights__section--wash">
			<div class="wt-rights__wrap">
				<?php $wt_heading( $wt_page['next_kicker'], $wt_page['next_heading'] ); ?>
				<?php if ( '' !== $wt_page['next_intro'] ) : ?>
					<p class="wt-rights__intro"><?php echo esc_html( $wt_page['next_intro'] ); ?></p>
				<?php endif; ?>
				<ol class="wt-rights__sheet">
					<?php foreach ( $wt_page['frames'] as $wt_frame ) : ?>
						<li class="wt-rights__frame<?php echo $wt_frame['marked'] ? ' is-marked' : ''; ?>">
							<small><?php echo esc_html( $wt_frame['label'] ); ?></small>
							<span><?php echo esc_html( $wt_frame['title'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ol>
				<p class="wt-rights__sheet-cta"><?php echo wt_rights_updates_button( 'project-next', $wt_page['signup_label'], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function. ?></p>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $wt_page['people'] ) : ?>
		<section id="people" class="wt-rights__section">
			<div class="wt-rights__wrap">
				<?php $wt_heading( $wt_page['people_kicker'], $wt_page['people_heading'] ); ?>
				<ul class="wt-rights__people">
					<?php foreach ( $wt_page['people'] as $wt_person ) : ?>
						<li>
							<?php if ( $wt_person['photo'] ) : ?>
								<?php echo wp_get_attachment_image( $wt_person['photo'], 'medium', false, array( 'alt' => '' ) ); ?>
							<?php endif; ?>
							<strong><?php echo esc_html( $wt_person['name'] ); ?></strong>
							<?php if ( '' !== $wt_person['role'] ) : ?>
								<span><?php echo esc_html( $wt_person['role'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $wt_page['faqs'] ) : ?>
		<section id="questions" class="wt-rights__section wt-rights__section--wash">
			<div class="wt-rights__wrap">
				<?php $wt_heading( $wt_page['faq_kicker'], $wt_page['faq_heading'] ); ?>
				<ul class="wt-rights__questions">
					<?php foreach ( $wt_page['faqs'] as $wt_faq ) : ?>
						<li><a href="<?php echo esc_url( (string) get_permalink( $wt_faq ) ); ?>"><?php echo esc_html( get_the_title( $wt_faq ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php echo wt_rights_donate_band( 'rights-project', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function. ?>

	<?php
	get_template_part(
		'modules/rights/schedule',
		null,
		array(
			'id'      => 'releases',
			'heading' => 'Seven regional releases. One global report.',
			'intro'   => 'The project begins with its announcement and white paper, then rolls out across seven regions before the complete global synthesis. Planned dates may change.',
		)
	);
	?>
</main>
<?php
get_footer();
