<?php
/**
 * Gravity Flow step: run ClickUp feeds at a chosen point in a workflow.
 *
 * Feeds selected on a ClickUp step are held back at form submission and run
 * when the workflow reaches the step, so a workflow can create a task early on
 * and then move it through statuses as approvals happen.
 *
 * @package gr-clickup
 * @since 1.0.0-beta-5
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

if ( class_exists( 'Gravity_Flow_Step_Feed_Add_On' ) && ! class_exists( 'GR_ClickUp_Flow_Step' ) ) {

	/**
	 * GR_ClickUp_Flow_Step class.
	 *
	 * @since 1.0.0-beta-5
	 */
	class GR_ClickUp_Flow_Step extends Gravity_Flow_Step_Feed_Add_On {

		/**
		 * Step type.
		 *
		 * @var string
		 */
		public $_step_type = 'gr_clickup';

		/**
		 * Feed add-on class this step runs feeds for.
		 *
		 * @var string
		 */
		protected $_class_name = 'GRClickUp';

		/**
		 * Feed add-on slug.
		 *
		 * @var string
		 */
		protected $_slug = 'gr-clickup';

		/**
		 * Step label shown in the workflow editor.
		 *
		 * @return string
		 */
		public function get_label() {
			return esc_html__( 'ClickUp', 'gr-clickup' );
		}

		/**
		 * Step icon.
		 *
		 * @return string
		 */
		public function get_icon_url() {
			return GR_CLICKUP_URL . 'assets/images/clickup-icon.svg';
		}

		/**
		 * Feed label shown in the step's feed list (this add-on stores it as feed_name).
		 *
		 * @param array $feed Feed.
		 * @return string
		 */
		public function get_feed_label( $feed ) {
			$name = isset( $feed['meta']['feed_name'] ) ? $feed['meta']['feed_name'] : '';
			$type = isset( $feed['meta']['content_type'] ) ? $feed['meta']['content_type'] : '';

			$types = array(
				'task'        => esc_html__( 'Create Task', 'gr-clickup' ),
				'task_update' => esc_html__( 'Update Task', 'gr-clickup' ),
				'doc'         => esc_html__( 'Create Document', 'gr-clickup' ),
			);

			if ( '' === $name ) {
				$name = sprintf( 'ClickUp Feed %d', isset( $feed['id'] ) ? $feed['id'] : 0 );
			}

			return isset( $types[ $type ] ) ? sprintf( '%s (%s)', $name, $types[ $type ] ) : $name;
		}
	}

	Gravity_Flow_Steps::register( new GR_ClickUp_Flow_Step() );
}
