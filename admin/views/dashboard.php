<?php
/**
 * Dashboard view.
 *
 * @package AgentGarrison
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$rayetun_ag_score_data    = Rayetun_AG_Visibility_Score::get_instance()->get_score();
$rayetun_ag_score         = $rayetun_ag_score_data['score'] ?? 0;
$rayetun_ag_grade         = $rayetun_ag_score_data['grade'] ?? 'F';
$rayetun_ag_pillars       = $rayetun_ag_score_data['pillars'] ?? array();
$rayetun_ag_checklist     = $rayetun_ag_score_data['checklist'] ?? array();
$rayetun_ag_analytics     = Rayetun_AG_Analytics::get_instance();
$rayetun_ag_recent_visits = $rayetun_ag_analytics->get_recent_visits( 5 );

$rayetun_ag_circumference = 2 * M_PI * 54;
$rayetun_ag_offset        = $rayetun_ag_circumference - ( $rayetun_ag_score / 100 ) * $rayetun_ag_circumference;
$rayetun_ag_ring_color    = $rayetun_ag_score >= 70 ? '#2E7D32' : ( $rayetun_ag_score >= 50 ? '#F0A500' : '#C62828' );
?>
<div class="agentgarrison-dashboard">
	<div class="agentgarrison-page-header">
		<h1 class="agentgarrison-page-title"><?php esc_html_e( 'Dashboard', 'agentgarrison' ); ?></h1>
		<p class="agentgarrison-page-subtitle"><?php esc_html_e( 'Your AI visibility overview', 'agentgarrison' ); ?></p>
	</div>

	<div class="agentgarrison-dashboard-grid">

		<!-- Score Ring -->
		<div class="agentgarrison-card agentgarrison-score-card">
			<div class="agentgarrison-score-ring-wrap">
				<svg class="agentgarrison-score-ring" viewBox="0 0 120 120">
					<circle cx="60" cy="60" r="54" fill="none" stroke="#E0E8EA" stroke-width="10"/>
					<circle cx="60" cy="60" r="54" fill="none"
						stroke="<?php echo esc_attr( $rayetun_ag_ring_color ); ?>"
						stroke-width="10"
						stroke-dasharray="<?php echo esc_attr( $rayetun_ag_circumference ); ?>"
						stroke-dashoffset="<?php echo esc_attr( $rayetun_ag_offset ); ?>"
						stroke-linecap="round"
						transform="rotate(-90 60 60)"/>
					<text class="agentgarrison-score-num" x="60" y="56" text-anchor="middle" style="font-size:24px;font-weight:700;">
						<?php echo absint( $rayetun_ag_score ); ?>
					</text>
					<text class="agentgarrison-score-grade" x="60" y="74" text-anchor="middle" style="font-size:12px;">
						<?php echo esc_html( $rayetun_ag_grade ); ?>
					</text>
				</svg>
			</div>
			<h3 class="agentgarrison-score-label"><?php esc_html_e( 'AI Visibility Score', 'agentgarrison' ); ?></h3>
		</div>

		<!-- Pillars -->
		<div class="agentgarrison-card agentgarrison-pillars-card">
			<h2 class="agentgarrison-card__title"><?php esc_html_e( 'Score Breakdown', 'agentgarrison' ); ?></h2>
			<div class="agentgarrison-pillars">
				<?php foreach ( $rayetun_ag_pillars as $rayetun_ag_pillar_key => $rayetun_ag_pillar ) :
					$rayetun_ag_pct   = absint( $rayetun_ag_pillar['score'] );
					$rayetun_ag_color = $rayetun_ag_pct >= 70 ? '#2E7D32' : ( $rayetun_ag_pct >= 50 ? '#F0A500' : '#C62828' );
				?>
				<div class="agentgarrison-pillar">
					<div class="agentgarrison-pillar__header">
						<span class="agentgarrison-pillar__label"><?php echo esc_html( $rayetun_ag_pillar['label'] ); ?></span>
						<span class="agentgarrison-pillar__score" style="color:<?php echo esc_attr( $rayetun_ag_color ); ?>">
							<?php echo absint( $rayetun_ag_pct ); ?>/100
						</span>
					</div>
					<div class="agentgarrison-progress-bar">
						<div class="agentgarrison-progress-bar__fill" style="width:<?php echo absint( $rayetun_ag_pct ); ?>%;background:<?php echo esc_attr( $rayetun_ag_color ); ?>;"></div>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Checklist -->
		<?php if ( ! empty( $rayetun_ag_checklist ) ) :
			// Filter out info-only items with no action for a cleaner list.
			$rayetun_ag_actionable = array_filter( $rayetun_ag_checklist, function( $rayetun_ag_ci ) {
				return ! empty( $rayetun_ag_ci['title'] );
			} );
		?>
		<div class="agentgarrison-card agentgarrison-checklist-card">
			<div class="agentgarrison-card__header">
				<h2 class="agentgarrison-card__title"><?php esc_html_e( 'Improvement Checklist', 'agentgarrison' ); ?></h2>
				<span class="agentgarrison-badge">
					<?php
					printf(
						/* translators: %d: number of tasks */
						esc_html( _n( '%d task', '%d tasks', count( $rayetun_ag_actionable ), 'agentgarrison' ) ),
						absint( count( $rayetun_ag_actionable ) )
					);
					?>
				</span>
			</div>
			<?php
			// Most important first; show the top 3 and fold the rest away so the
			// owner sees what to do next, not a wall of tasks.
			$rayetun_ag_rank = array( 'high' => 0, 'medium' => 1, 'low' => 2 );
			uasort( $rayetun_ag_actionable, function ( $a, $b ) use ( $rayetun_ag_rank ) {
				return ( $rayetun_ag_rank[ $a['priority'] ?? 'low' ] ?? 2 ) <=> ( $rayetun_ag_rank[ $b['priority'] ?? 'low' ] ?? 2 );
			} );
			$rayetun_ag_top  = array_slice( $rayetun_ag_actionable, 0, 3 );
			$rayetun_ag_rest = array_slice( $rayetun_ag_actionable, 3 );
			?>
			<p class="agentgarrison-card__desc"><?php esc_html_e( 'Start with these. Each one makes your site easier for AI assistants to read and cite.', 'agentgarrison' ); ?></p>
			<div class="agentgarrison-checklist">
				<?php
				foreach ( array( $rayetun_ag_top, $rayetun_ag_rest ) as $rayetun_ag_part => $rayetun_ag_items ) :
					if ( empty( $rayetun_ag_items ) ) {
						continue;
					}
					if ( 1 === $rayetun_ag_part ) :
						?>
				<details class="agentgarrison-checklist-more">
					<summary class="agentgarrison-link">
						<?php
						printf(
							/* translators: %d: number of further tasks */
							esc_html( _n( 'Show %d more task', 'Show %d more tasks', count( $rayetun_ag_items ), 'agentgarrison' ) ),
							absint( count( $rayetun_ag_items ) )
						);
						?>
					</summary>
						<?php
					endif;
					foreach ( $rayetun_ag_items as $rayetun_ag_ci ) :
					$rayetun_ag_priority_map = array(
						'high'   => array( 'label' => __( 'High', 'agentgarrison' ),   'class' => 'is-high' ),
						'medium' => array( 'label' => __( 'Medium', 'agentgarrison' ), 'class' => 'is-medium' ),
						'low'    => array( 'label' => __( 'Info', 'agentgarrison' ),   'class' => 'is-low' ),
					);
					$rayetun_ag_p    = $rayetun_ag_priority_map[ $rayetun_ag_ci['priority'] ] ?? $rayetun_ag_priority_map['low'];
					$rayetun_ag_icon = $rayetun_ag_ci['icon'] ?? '•';
				?>
				<div class="agentgarrison-checklist-item agentgarrison-checklist-item--<?php echo esc_attr( $rayetun_ag_ci['priority'] ); ?>">
					<div class="agentgarrison-checklist-item__icon"><?php echo esc_html( $rayetun_ag_icon ); ?></div>
					<div class="agentgarrison-checklist-item__body">
						<div class="agentgarrison-checklist-item__header">
							<strong class="agentgarrison-checklist-item__title"><?php echo esc_html( $rayetun_ag_ci['title'] ); ?></strong>
							<span class="agentgarrison-priority-badge agentgarrison-priority-badge--<?php echo esc_attr( $rayetun_ag_ci['priority'] ); ?>">
								<?php echo esc_html( $rayetun_ag_p['label'] ); ?>
							</span>
						</div>
						<p class="agentgarrison-checklist-item__desc"><?php echo esc_html( $rayetun_ag_ci['description'] ); ?></p>
					</div>
					<?php if ( ! empty( $rayetun_ag_ci['action_url'] ) ) : ?>
					<a href="<?php echo esc_url( $rayetun_ag_ci['action_url'] ); ?>"
					   class="agentgarrison-btn agentgarrison-btn--secondary agentgarrison-btn--sm agentgarrison-checklist-item__btn">
						<?php echo esc_html( $rayetun_ag_ci['action_label'] ); ?> →
					</a>
					<?php endif; ?>
				</div>
					<?php
					endforeach;
					if ( 1 === $rayetun_ag_part ) {
						echo '</details>';
					}
				endforeach;
				?>
			</div>
		</div>
		<?php endif; ?>

		<!-- Live Bot Activity -->
		<?php
		$rayetun_ag_seed_id = 0;
		if ( ! empty( $rayetun_ag_recent_visits ) ) {
			$rayetun_ag_seed_id = (int) $rayetun_ag_recent_visits[0]['id'];
		}
		?>
		<div class="agentgarrison-card agentgarrison-recent-card agentgarrison-livefeed"
			data-last-id="<?php echo absint( $rayetun_ag_seed_id ); ?>"
			data-enabled="<?php echo Rayetun_AG_Modules::is_enabled( 'analytics' ) ? '1' : '0'; ?>">
			<div class="agentgarrison-card__header">
				<h2 class="agentgarrison-card__title">
					<?php esc_html_e( 'Live Bot Activity', 'agentgarrison' ); ?>
					<span class="agentgarrison-live-dot js-live-dot" title="<?php esc_attr_e( 'Live — updates automatically', 'agentgarrison' ); ?>"></span>
				</h2>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=agentgarrison&tab=analytics' ) ); ?>" class="agentgarrison-link">
					<?php esc_html_e( 'View all →', 'agentgarrison' ); ?>
				</a>
			</div>

			<?php if ( ! Rayetun_AG_Modules::is_enabled( 'analytics' ) ) : ?>
				<p class="agentgarrison-empty-state"><?php esc_html_e( 'Enable the Bot Analytics module in Settings to see live bot activity.', 'agentgarrison' ); ?></p>
			<?php else : ?>
				<div class="agentgarrison-livefeed-list js-livefeed-list">
					<?php if ( empty( $rayetun_ag_recent_visits ) ) : ?>
						<p class="agentgarrison-empty-state js-livefeed-empty"><?php esc_html_e( 'Waiting for bot activity… Bots typically crawl within a few days of your site going live.', 'agentgarrison' ); ?></p>
					<?php else : ?>
						<?php foreach ( $rayetun_ag_recent_visits as $rayetun_ag_visit ) : ?>
						<div class="agentgarrison-feed-row" data-id="<?php echo absint( $rayetun_ag_visit['id'] ); ?>">
							<span class="agentgarrison-feed-row__bot agentgarrison-badge"><?php echo esc_html( $rayetun_ag_visit['bot_name'] ); ?></span>
							<span class="agentgarrison-feed-row__path agentgarrison-truncate"><?php echo esc_html( wp_make_link_relative( $rayetun_ag_visit['page_url'] ) ); ?></span>
							<span class="agentgarrison-feed-row__time"><?php echo esc_html( human_time_diff( strtotime( $rayetun_ag_visit['visited_at'] ), time() ) . ' ' . __( 'ago', 'agentgarrison' ) ); ?></span>
						</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- What works on this site -->
		<?php
		$rayetun_ag_wp_ver  = (string) get_bloginfo( 'version' );
		$rayetun_ag_ai_kind = Rayetun_AG_AI_Provider::active_backend();
		$rayetun_ag_pretty  = (bool) get_option( 'permalink_structure' );
		$rayetun_ag_compat  = array(
			array(
				'state' => 'ok',
				/* translators: %s: WordPress version */
				'label' => sprintf( __( 'WordPress %s', 'agentgarrison' ), $rayetun_ag_wp_ver ),
				'note'  => __( 'Bot control, llms.txt, Markdown, schema, analytics and reports work on every supported version.', 'agentgarrison' ),
			),
			array(
				'state' => $rayetun_ag_pretty ? 'ok' : 'warn',
				'label' => __( 'Pretty permalinks', 'agentgarrison' ),
				'note'  => $rayetun_ag_pretty
					? __( 'On. /llms.txt and the per-page Markdown links resolve.', 'agentgarrison' )
					: __( 'Off. Choose any setting other than Plain under Settings → Permalinks so /llms.txt can be served.', 'agentgarrison' ),
			),
			array(
				'state' => 'none' !== $rayetun_ag_ai_kind ? 'ok' : 'off',
				'label' => __( 'AI provider', 'agentgarrison' ),
				'note'  => 'none' !== $rayetun_ag_ai_kind
					? __( 'Connected. Citation Monitor can check real AI answers.', 'agentgarrison' )
					: __( 'Not connected. Citation Monitor shows sample data until you connect one.', 'agentgarrison' ),
			),
			array(
				'state' => Rayetun_AG_MCP::abilities_available() ? 'ok' : 'off',
				'label' => __( 'Abilities API (WordPress 6.9+)', 'agentgarrison' ),
				'note'  => Rayetun_AG_MCP::abilities_available()
					? __( 'Available. AgentGarrison registers its read-only abilities.', 'agentgarrison' )
					: __( 'Not on this version. MCP and Agent Control wait for WordPress 6.9+.', 'agentgarrison' ),
			),
			array(
				'state' => Rayetun_AG_MCP::mcp_adapter_active() ? 'ok' : 'off',
				'label' => __( 'MCP Adapter plugin', 'agentgarrison' ),
				'note'  => Rayetun_AG_MCP::mcp_adapter_active()
					? __( 'Active. AI agents can connect to your site over MCP.', 'agentgarrison' )
					: __( 'Not active. Only needed if you want AI agents to connect over MCP.', 'agentgarrison' ),
			),
			array(
				'state' => Rayetun_AG_Agent_Control::audit_log_supported() ? 'ok' : 'off',
				'label' => __( 'Agent activity log (WordPress 7.1+)', 'agentgarrison' ),
				'note'  => Rayetun_AG_Agent_Control::audit_log_supported()
					? __( 'Available. Agent actions are recorded when Agent Control is on.', 'agentgarrison' )
					: __( 'Needs WordPress 7.1 or later.', 'agentgarrison' ),
			),
		);
		if ( Rayetun_AG_Honeypot::behind_proxy() ) {
			$rayetun_ag_compat[] = array(
				'state' => 'warn',
				'label' => __( 'Proxy or CDN detected', 'agentgarrison' ),
				'note'  => __( 'Some CDNs (Cloudflare included) block AI crawlers by default before they reach WordPress. If you want AI assistants to read your site, allow them in your CDN settings too. Pages a CDN serves from its cache are not counted in Bot Analytics.', 'agentgarrison' ),
			);
		}
		$rayetun_ag_state_label = array(
			'ok'   => __( 'Working', 'agentgarrison' ),
			'off'  => __( 'Not active', 'agentgarrison' ),
			'warn' => __( 'Check this', 'agentgarrison' ),
		);
		?>
		<div class="agentgarrison-card agentgarrison-compat-card">
			<h2 class="agentgarrison-card__title"><?php esc_html_e( 'What works on this site', 'agentgarrison' ); ?></h2>
			<ul class="agentgarrison-compat">
				<?php foreach ( $rayetun_ag_compat as $rayetun_ag_row ) : ?>
				<li>
					<span class="agentgarrison-compat__state is-<?php echo esc_attr( $rayetun_ag_row['state'] ); ?>"><?php echo esc_html( $rayetun_ag_state_label[ $rayetun_ag_row['state'] ] ); ?></span>
					<span><strong><?php echo esc_html( $rayetun_ag_row['label'] ); ?></strong> — <?php echo esc_html( $rayetun_ag_row['note'] ); ?></span>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>

	</div>
</div>
