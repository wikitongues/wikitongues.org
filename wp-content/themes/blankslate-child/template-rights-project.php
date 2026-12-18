<?php
/**
 * Template Name: Language Rights project
 *
 * The project page for the Report on the Global State of Language Rights, at
 * /language-rights/, following Kristen's launch prototype (plan 2.2, "Project
 * page before the announcement"). Blocks in order: hero, why this matters (the
 * page content), background and method (the white paper), the donate band
 * and the publication schedule.
 *
 * Each block's copy is edited in the ACF group "Template: Language Rights
 * project"; an empty field hides its block. The white paper is a document
 * picked there: the block links to its page, and the PDF is the release's
 * paper_url (wt_rights_paper_links(); until a document is picked, the old
 * inline text and PDF). The hero kicker (the announcement, then the next
 * region) and the schedule come from the imported release.
 */
get_header();

$wt_front        = wt_rights_front_matter();
$wt_announcement = (array) ( $wt_front['announcement'] ?? array() );
$wt_announced_on = (string) ( $wt_announcement['release_date'] ?? '' );
$wt_paper_url    = (string) ( $wt_announcement['paper_url'] ?? '' );
$wt_page         = wt_rights_project_fields( (int) get_queried_object_id() );
$wt_deck         = '' !== $wt_page['deck'] ? $wt_page['deck'] : (string) ( $wt_front['summary'] ?? '' );
$wt_paper_file   = (int) $wt_page['paper_file'] > 0 ? (string) wp_get_attachment_url( (int) $wt_page['paper_file'] ) : '';
$wt_paper        = wt_rights_paper_links( wt_rights_paper_document_url(), $wt_page['paper_text'], $wt_paper_file, $wt_paper_url );
$wt_paper_out    = '' !== $wt_paper['read'] || '' !== $wt_paper['text'] || '' !== $wt_paper['pdf'];
$wt_has_schedule = (bool) wt_rights_regions();
$wt_next         = wt_rights_next_region();
$wt_kicker       = wt_rights_project_kicker(
	$wt_announced_on,
	wt_rights_today_eastern(),
	$wt_next ? $wt_next->name : '',
	$wt_next ? (string) get_term_meta( $wt_next->term_id, 'release_date', true ) : '',
	(string) ( $wt_front['synthesis']['release_date'] ?? '' )
);

$wt_toc = array( 'why' => 'Why this matters' );
if ( $wt_paper_out ) {
	$wt_toc['paper'] = 'White paper';
}
$wt_toc['support'] = 'Support the project';
if ( $wt_has_schedule ) {
	$wt_toc['releases'] = 'Release schedule';
}
?>
<main class="wt-rights wt-rights--project">
	<header class="wt-rights__hero">
		<div class="wt-rights__wrap">
			<p class="wt-rights__kicker"><?php echo esc_html( $wt_kicker ); ?></p>
			<h1>The Global State of Language Rights</h1>
			<?php if ( '' !== $wt_deck ) : ?>
				<p class="wt-rights__deck"><?php echo esc_html( $wt_deck ); ?></p>
			<?php endif; ?>
			<p><?php echo wt_rights_updates_button( 'project', $wt_page['signup_label'], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function. ?></p>
		</div>
	</header>

	<?php get_template_part( 'modules/rights/jumpnav', null, array( 'links' => $wt_toc ) ); ?>

	<section id="why" class="wt-rights__section">
		<div class="wt-rights__wrap">
			<?php if ( '' !== $wt_page['why_kicker'] ) : ?>
				<p class="wt-rights__kicker"><?php echo esc_html( $wt_page['why_kicker'] ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $wt_page['why_heading'] ) : ?>
				<h2><?php echo esc_html( $wt_page['why_heading'] ); ?></h2>
			<?php endif; ?>
			<div class="wt-rights__intro wt_prose">
				<?php
				while ( have_posts() ) {
					the_post();
					the_content();
				}
				?>
			</div>
		</div>
	</section>

	<?php if ( $wt_paper_out ) : ?>
		<section id="paper" class="wt-rights__section wt-rights__section--wash">
			<div class="wt-rights__wrap">
				<?php if ( '' !== $wt_page['paper_kicker'] ) : ?>
					<p class="wt-rights__kicker"><?php echo esc_html( $wt_page['paper_kicker'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $wt_page['paper_intro'] ) : ?>
					<div class="wt-rights__paper-intro"><?php echo wp_kses_post( wpautop( $wt_page['paper_intro'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( '' !== $wt_paper['read'] ) : ?>
					<p class="wt-rights__paper-links">
						<a class="wt-rights__paper-read" href="<?php echo esc_url( $wt_paper['read'] ); ?>" data-rights-paper="project-open">Read the white paper →</a>
						<?php if ( '' !== $wt_paper['pdf'] ) : ?>
							<a class="wt-rights__paper-pdf" href="<?php echo esc_url( $wt_paper['pdf'] ); ?>" data-rights-paper="project">Download the white paper (PDF)</a>
						<?php endif; ?>
					</p>
				<?php else : ?>
					<details class="wt-rights__paper">
						<summary data-rights-paper="project-open">Read the white paper</summary>
						<div class="wt-rights__paper-body wt_prose">
							<?php echo wp_kses_post( $wt_paper['text'] ); ?>
							<?php if ( '' !== $wt_paper['pdf'] ) : ?>
								<p><a class="wt-rights__paper-pdf" href="<?php echo esc_url( $wt_paper['pdf'] ); ?>" data-rights-paper="project">Download the white paper (PDF)</a></p>
							<?php endif; ?>
						</div>
					</details>
				<?php endif; ?>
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
			'heading' => '' !== $wt_page['schedule_heading'] ? $wt_page['schedule_heading'] : 'Regional releases',
			'intro'   => '' !== $wt_page['schedule_intro'] ? $wt_page['schedule_intro'] : 'The report will roll out in seven regional installments. Planned dates may change.',
			'signup'  => 'Join the mailing list',
			'actions' => false,
		)
	);
	?>
</main>
<?php
get_footer();
