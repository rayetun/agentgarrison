<?php
/**
 * First-run setup wizard.
 *
 * Three steps that match what the plugin promises: choose which AI bots may
 * read the site, add the questions you want AI answers to mention you for
 * (Citation Monitor), then honest next steps. llms.txt needs no step: it is
 * generated on first request from your posts and site tagline.
 *
 * Shown as an overlay on AgentGarrison screens until completed or skipped,
 * and again on demand from Settings (?page=agentgarrison&ag-setup=1).
 *
 * @package AgentGarrison
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rayetun_AG_Onboarding {

	/** Questions the wizard accepts; more can be added in Citation Monitor. */
	const WIZARD_QUESTIONS = 3;

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public static function is_complete() {
		return (bool) get_option( 'rayetun_ag_onboarding_complete', false );
	}

	/**
	 * URL that reopens the wizard.
	 *
	 * @return string
	 */
	public static function rerun_url() {
		return add_query_arg(
			array(
				'page'     => 'agentgarrison',
				'ag-setup' => '1',
			),
			admin_url( 'admin.php' )
		);
	}

	private function __construct() {
		add_action( 'wp_ajax_rayetun_ag_onboarding_step', array( $this, 'handle_step' ) );
		add_action( 'wp_ajax_rayetun_ag_onboarding_skip', array( $this, 'handle_skip' ) );

		// Inject the wizard overlay on AgentGarrison screens only.
		add_action( 'admin_footer', array( $this, 'maybe_render_wizard' ) );
	}

	public function maybe_render_wizard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, 'agentgarrison' ) ) {
			return;
		}
		// Re-run on request from Settings: a read-only display flag, no state change.
		$rerun = isset( $_GET['ag-setup'] ) && '1' === $_GET['ag-setup']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( self::is_complete() && ! $rerun ) {
			return;
		}
		$this->render_wizard();
	}

	/**
	 * Recent post and page titles, offered as one-click question ideas.
	 *
	 * @return string[]
	 */
	private function question_ideas() {
		$posts = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'posts_per_page' => 12,
				'has_password'   => false,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$ideas = array();
		foreach ( $posts as $post ) {
			$title = trim( Rayetun_AG_Content_Access::plain_title( $post ) );
			// Short, generic page names ("About", "Contact") make poor questions.
			if ( str_word_count( $title ) < 3 || mb_strlen( $title ) > 90 ) {
				continue;
			}
			$ideas[] = $title;
			if ( count( $ideas ) >= 4 ) {
				break;
			}
		}
		return $ideas;
	}

	// -------------------------------------------------------------------------
	// Wizard HTML
	// -------------------------------------------------------------------------

	private function render_wizard() {
		$rayetun_ag_labels = array(
			1 => __( 'AI bots', 'agentgarrison' ),
			2 => __( 'Your questions', 'agentgarrison' ),
			3 => __( 'Done', 'agentgarrison' ),
		);
		$rayetun_ag_ideas     = $this->question_ideas();
		$rayetun_ag_cm_on     = Rayetun_AG_Modules::is_enabled( 'citation_monitor' );
		$rayetun_ag_ai_live   = class_exists( 'Rayetun_AG_AI_Provider' ) && 'none' !== Rayetun_AG_AI_Provider::active_backend();
		$rayetun_ag_cm_url    = add_query_arg( array( 'page' => 'agentgarrison', 'tab' => 'citation-monitor' ), admin_url( 'admin.php' ) );
		$rayetun_ag_an_url    = add_query_arg( array( 'page' => 'agentgarrison', 'tab' => 'analytics' ), admin_url( 'admin.php' ) );
		$rayetun_ag_bc_url    = add_query_arg( array( 'page' => 'agentgarrison', 'tab' => 'bot-control' ), admin_url( 'admin.php' ) );
		$rayetun_ag_md_on     = Rayetun_AG_Modules::is_enabled( 'markdown_agents' );
		?>
		<div class="ag-wizard-overlay" id="ag-wizard" role="dialog" aria-modal="true" aria-labelledby="ag-wizard-title-1">
			<div class="ag-wizard-modal">

				<div class="ag-wizard-progress">
					<?php foreach ( $rayetun_ag_labels as $rayetun_ag_wi => $rayetun_ag_label ) : ?>
					<div class="ag-wizard-step <?php echo 1 === $rayetun_ag_wi ? 'is-active' : ''; ?>" data-step="<?php echo absint( $rayetun_ag_wi ); ?>">
						<span class="ag-wizard-step__num"><?php echo absint( $rayetun_ag_wi ); ?></span>
						<span class="ag-wizard-step__label"><?php echo esc_html( $rayetun_ag_label ); ?></span>
					</div>
					<?php endforeach; ?>
				</div>

				<div class="ag-wizard-body">

					<!-- Step 1: which AI bots may read the site -->
					<div class="ag-wizard-panel is-active" data-panel="1">
						<h2 class="ag-wizard-title" id="ag-wizard-title-1"><?php esc_html_e( 'Which AI bots may read your site?', 'agentgarrison' ); ?></h2>
						<p class="ag-wizard-desc"><?php esc_html_e( 'AgentGarrison writes the robots.txt rules for you. You can change any bot later in Bot Control.', 'agentgarrison' ); ?></p>

						<div class="ag-wizard-choices" role="radiogroup">
							<label class="ag-wizard-choice is-active">
								<input type="radio" name="bw_bot_policy" value="recommended" checked>
								<span class="ag-wizard-choice__icon" aria-hidden="true">✅</span>
								<span class="ag-wizard-choice__body">
									<strong><?php esc_html_e( 'Recommended', 'agentgarrison' ); ?></strong>
									<span><?php esc_html_e( 'Let AI search and assistants read you, so you can appear in their answers. Block bots that collect content to train AI models.', 'agentgarrison' ); ?></span>
								</span>
							</label>
							<label class="ag-wizard-choice">
								<input type="radio" name="bw_bot_policy" value="open">
								<span class="ag-wizard-choice__icon" aria-hidden="true">🌐</span>
								<span class="ag-wizard-choice__body">
									<strong><?php esc_html_e( 'Open', 'agentgarrison' ); ?></strong>
									<span><?php esc_html_e( 'Allow every AI bot, including those that train AI models on your content.', 'agentgarrison' ); ?></span>
								</span>
							</label>
							<label class="ag-wizard-choice">
								<input type="radio" name="bw_bot_policy" value="strict">
								<span class="ag-wizard-choice__icon" aria-hidden="true">🔒</span>
								<span class="ag-wizard-choice__body">
									<strong><?php esc_html_e( 'Strict', 'agentgarrison' ); ?></strong>
									<span><?php esc_html_e( 'Block AI bots, including AI search. Your site may stop appearing in AI answers. SEO tools such as Ahrefs and Semrush are not affected.', 'agentgarrison' ); ?></span>
								</span>
							</label>
						</div>
					</div>

					<!-- Step 2: questions to track in Citation Monitor -->
					<div class="ag-wizard-panel" data-panel="2">
						<h2 class="ag-wizard-title"><?php esc_html_e( 'What should AI answers mention you for?', 'agentgarrison' ); ?></h2>
						<p class="ag-wizard-desc"><?php esc_html_e( 'Write up to three questions a customer might ask ChatGPT, Gemini, Claude or Perplexity. Citation Monitor tracks whether the answers point to your site.', 'agentgarrison' ); ?></p>

						<?php if ( $rayetun_ag_cm_on ) : ?>
						<div class="ag-wizard-field ag-wizard-questions">
							<?php for ( $rayetun_ag_q = 1; $rayetun_ag_q <= self::WIZARD_QUESTIONS; $rayetun_ag_q++ ) : ?>
							<label class="screen-reader-text" for="ag-wizard-q<?php echo absint( $rayetun_ag_q ); ?>">
								<?php
								/* translators: %d: question number */
								echo esc_html( sprintf( __( 'Question %d', 'agentgarrison' ), $rayetun_ag_q ) );
								?>
							</label>
							<input type="text" class="agentgarrison-input js-wizard-question" id="ag-wizard-q<?php echo absint( $rayetun_ag_q ); ?>"
								maxlength="<?php echo absint( Rayetun_AG_Citation_Monitor::MAX_QUESTION_LENGTH ); ?>"
								placeholder="<?php echo 1 === $rayetun_ag_q ? esc_attr__( 'e.g. What is the best bakery in Leeds for wedding cakes?', 'agentgarrison' ) : ''; ?>">
							<?php endfor; ?>

							<?php if ( $rayetun_ag_ideas ) : ?>
							<div class="ag-wizard-ideas">
								<span class="ag-wizard-ideas__label"><?php esc_html_e( 'Ideas from your posts:', 'agentgarrison' ); ?></span>
								<?php foreach ( $rayetun_ag_ideas as $rayetun_ag_idea ) : ?>
								<button type="button" class="ag-wizard-idea js-wizard-idea" data-idea="<?php echo esc_attr( $rayetun_ag_idea ); ?>"><?php echo esc_html( $rayetun_ag_idea ); ?></button>
								<?php endforeach; ?>
							</div>
							<?php endif; ?>

							<p class="agentgarrison-hint">
								<?php
								if ( $rayetun_ag_ai_live ) {
									esc_html_e( 'An AI provider is connected, so scheduled checks send these questions to it and use a little of your provider credit.', 'agentgarrison' );
								} else {
									esc_html_e( 'No AI provider is connected yet, so you will see sample results, clearly marked, built from your own posts. Connect a provider later to check real answers.', 'agentgarrison' );
								}
								?>
							</p>
						</div>
						<?php else : ?>
						<p class="agentgarrison-hint"><?php esc_html_e( 'Citation Monitor is turned off in Settings, so this step is skipped. Turn it on any time.', 'agentgarrison' ); ?></p>
						<?php endif; ?>
					</div>

					<!-- Step 3: honest next steps -->
					<div class="ag-wizard-panel" data-panel="3">
						<h2 class="ag-wizard-title"><?php esc_html_e( "You're set up", 'agentgarrison' ); ?></h2>
						<p class="ag-wizard-desc"><?php esc_html_e( 'Here is where to look next. Everything is measured on your own server, with no account.', 'agentgarrison' ); ?></p>

						<ul class="ag-wizard-next-steps">
							<?php if ( $rayetun_ag_cm_on ) : ?>
							<li><span aria-hidden="true">🔎</span> <a href="<?php echo esc_url( $rayetun_ag_cm_url ); ?>"><?php esc_html_e( 'Citation Monitor', 'agentgarrison' ); ?></a> — <?php esc_html_e( 'whether AI answers to your questions mention you.', 'agentgarrison' ); ?></li>
							<?php endif; ?>
							<li><span aria-hidden="true">📊</span> <a href="<?php echo esc_url( $rayetun_ag_an_url ); ?>"><?php esc_html_e( 'Bot Analytics', 'agentgarrison' ); ?></a> — <?php esc_html_e( 'AI crawler visits appear as bots arrive, usually within a day or two.', 'agentgarrison' ); ?></li>
							<li><span aria-hidden="true">🛡️</span> <a href="<?php echo esc_url( $rayetun_ag_bc_url ); ?>"><?php esc_html_e( 'Bot Control', 'agentgarrison' ); ?></a> — <?php esc_html_e( 'fine-tune any of the 30 AI bots one by one.', 'agentgarrison' ); ?></li>
							<li><span aria-hidden="true">📄</span> <?php esc_html_e( 'Your /llms.txt is ready too. It is optional: no major AI provider has confirmed using it yet, and it costs nothing to have.', 'agentgarrison' ); ?></li>
						</ul>

						<?php if ( ! $rayetun_ag_md_on ) : ?>
						<div class="ag-wizard-option">
							<label class="ag-wizard-option__label">
								<input type="checkbox" class="js-wizard-markdown" value="1">
								<span>
									<strong><?php esc_html_e( 'Give AI agents a clean copy of each page', 'agentgarrison' ); ?></strong>
									<?php esc_html_e( 'Markdown for Agents answers agents that ask for Markdown with the page as clean Markdown, on the same address. Visitors still see your normal pages.', 'agentgarrison' ); ?>
								</span>
							</label>
							<p class="agentgarrison-hint"><?php esc_html_e( 'If your site uses a page cache or a CDN, check afterwards that it respects the Vary: Accept header, so people never get the Markdown copy. The module\'s screen has a test for this.', 'agentgarrison' ); ?></p>
						</div>
						<?php endif; ?>
					</div>

				</div><!-- .ag-wizard-body -->

				<div class="ag-wizard-footer">
					<button type="button" class="agentgarrison-btn agentgarrison-btn--secondary ag-wizard-skip js-wizard-skip">
						<?php esc_html_e( 'Skip setup', 'agentgarrison' ); ?>
					</button>
					<div class="ag-wizard-footer__right">
						<button type="button" class="agentgarrison-btn agentgarrison-btn--secondary ag-wizard-back js-wizard-back" hidden>
							← <?php esc_html_e( 'Back', 'agentgarrison' ); ?>
						</button>
						<button type="button" class="agentgarrison-btn agentgarrison-btn--primary ag-wizard-next js-wizard-next">
							<?php esc_html_e( 'Next', 'agentgarrison' ); ?> →
						</button>
						<button type="button" class="agentgarrison-btn agentgarrison-btn--primary ag-wizard-finish js-wizard-finish" hidden
							data-target="<?php echo esc_url( $rayetun_ag_cm_on ? $rayetun_ag_cm_url : admin_url( 'admin.php?page=agentgarrison' ) ); ?>">
							<?php echo $rayetun_ag_cm_on ? esc_html__( 'See my questions', 'agentgarrison' ) : esc_html__( 'Go to Dashboard', 'agentgarrison' ); ?> →
						</button>
					</div>
				</div>

			</div><!-- .ag-wizard-modal -->
		</div><!-- .ag-wizard-overlay -->
		<?php
	}

	// -------------------------------------------------------------------------
	// AJAX
	// -------------------------------------------------------------------------

	public function handle_step() {
		check_ajax_referer( 'rayetun_ag_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'agentgarrison' ) ), 403 );
		}

		$step  = absint( $_POST['step'] ?? 0 );
		$added = 0;

		switch ( $step ) {
			case 1:
				$policy = sanitize_key( wp_unslash( $_POST['policy'] ?? 'recommended' ) );
				$this->apply_bot_policy( $policy );
				break;

			case 2:
				$raw   = isset( $_POST['questions'] ) ? (array) wp_unslash( $_POST['questions'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per item below.
				$added = $this->add_questions( array_map( 'sanitize_text_field', $raw ) );
				break;

			case 3:
				// Opt-in only: a cache that ignores Vary: Accept could serve the
				// Markdown copy to people, so it is never turned on by default.
				if ( ! empty( $_POST['markdown'] ) && '1' === sanitize_key( wp_unslash( $_POST['markdown'] ) ) ) {
					Rayetun_AG_Modules::set( 'markdown_agents', true );
				}
				update_option( 'rayetun_ag_onboarding_complete', true );
				break;
		}

		// Each step changes a pillar's state, so refresh the dashboard score.
		Rayetun_AG_Visibility_Score::invalidate();

		wp_send_json_success( array( 'added' => $added ) );
	}

	public function handle_skip() {
		check_ajax_referer( 'rayetun_ag_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'agentgarrison' ) ), 403 );
		}
		update_option( 'rayetun_ag_onboarding_complete', true );
		wp_send_json_success();
	}

	/**
	 * Add the wizard's questions to Citation Monitor, with the same limits as
	 * its own form: length cap, total cap, no duplicates. Without a live AI
	 * provider, sample results are generated so the screen is not empty.
	 *
	 * @param string[] $questions Sanitized questions.
	 * @return int Number added.
	 */
	private function add_questions( $questions ) {
		if ( ! Rayetun_AG_Modules::is_enabled( 'citation_monitor' ) || ! class_exists( 'Rayetun_AG_Citation_Monitor' ) ) {
			return 0;
		}
		global $wpdb;
		$table   = $wpdb->prefix . Rayetun_AG_DB::CITATION_KEYWORDS_TABLE;
		$monitor = Rayetun_AG_Citation_Monitor::get_instance();
		$live    = class_exists( 'Rayetun_AG_AI_Provider' ) && 'none' !== Rayetun_AG_AI_Provider::active_backend();
		$added   = 0;

		foreach ( array_slice( array_unique( array_filter( array_map( 'trim', $questions ) ) ), 0, self::WIZARD_QUESTIONS ) as $question ) {
			if ( mb_strlen( $question ) > Rayetun_AG_Citation_Monitor::MAX_QUESTION_LENGTH ) {
				$question = mb_substr( $question, 0, Rayetun_AG_Citation_Monitor::MAX_QUESTION_LENGTH );
			}
			$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $count >= Rayetun_AG_Citation_Monitor::MAX_QUESTIONS ) {
				break;
			}
			$exists = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE keyword = %s', $table, $question ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $exists ) {
				continue;
			}
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'keyword'  => $question,
					'added_at' => current_time( 'mysql', true ),
				),
				array( '%s', '%s' )
			);
			if ( $wpdb->insert_id && ! $live ) {
				$monitor->generate_demo_results( (int) $wpdb->insert_id, $question );
			}
			++$added;
		}
		return $added;
	}

	private function apply_bot_policy( $policy ) {
		$presets = array(
			'recommended' => array(
				'ai_trainer'      => 'block',
				'ai_assistant'    => 'allow',
				'ai_search'       => 'allow',
				'seo_crawler'     => 'allow',
				'general_scraper' => 'block',
			),
			'open'        => array(
				'ai_trainer'      => 'allow',
				'ai_assistant'    => 'allow',
				'ai_search'       => 'allow',
				'seo_crawler'     => 'allow',
				'general_scraper' => 'allow',
			),
			// Blocks AI bots only; SEO tools are a separate decision (Bot Control).
			'strict'      => array(
				'ai_trainer'      => 'block',
				'ai_assistant'    => 'block',
				'ai_search'       => 'block',
				'seo_crawler'     => 'allow',
				'general_scraper' => 'block',
			),
		);

		if ( ! isset( $presets[ $policy ] ) ) {
			$policy = 'recommended';
		}

		$settings               = get_option( 'rayetun_ag_bot_settings', array() );
		$settings['categories'] = $presets[ $policy ];
		update_option( 'rayetun_ag_bot_settings', $settings );
	}
}
