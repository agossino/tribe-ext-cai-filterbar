<?php

use Tribe\Events\Filterbar\Views\V2\Filters\Context_Filter;

class Total_Ascent extends \Tribe__Events__Filterbar__Filter {
	// Use the trait required for filters to correctly work with Views V2 code.
	use Context_Filter;

	public $type = 'range';

	protected $alias = '';
	protected $custom_field = "_ecp_custom_11";
	// public $slug ="_ecp_custom_11";

	/**
	 * Retrieves the min, max, and step values for the range slider.
	 *
	 * This function checks if there is a current value set for the filter. If so, it uses that to determine the min
	 * and max values. If not, it queries the database to find the minimum and maximum values of the custom field
	 * across all events.
	 *
	 * @return array An associative array containing 'min', 'max', and 'step' values for the range slider.
	 */
	protected function get_values()
	{
		global $wpdb;
		$this->custom_field = "_ecp_custom_11";
		$values = '';
		$all_values = array();
		$start = 0;
		$end = 0;

		if (isset($this->currentValue)) {
			$values = $this->currentValue;
			if (is_string($values) && strpos($values, '-') !== false) {
				list($start, $end) = explode('-', $values);
			} elseif (is_array($values) && count($values) === 2) {
				$start = (int) $values[0];
				$end = (int) $values[1];
			}
		} else {
			$results = $wpdb->get_results($wpdb->prepare(
				"SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value != '' AND meta_value REGEXP '^[0-9]+(\\.[0-9]+)?$' ORDER BY meta_value ASC",
				$this->custom_field
			));
			foreach ($results as $result) {
				if (!empty($result->meta_value)) {
					$all_values[] = (int) $result->meta_value;
				}
			}
			$start = min($all_values);
			$end = max($all_values);
		}

		return array(
			'min' => $start,
			'max' => $end,
			'step' => 50,
		);
	}
	/**
	 * Sets up the filter JOIN clause(s).
	 *
	 * This will be added to the running events query to join in the custom field meta table so we can filter on it.
	 *
	 * @throws Exception
	 */
	protected function setup_join_clause()
	{
		if (method_exists('Tribe__Events__Query', 'posts_join')) {
			add_filter('posts_join', array('Tribe__Events__Query', 'posts_join'), 10, 2);
		}

		global $wpdb;

		$this->alias = 'postmeta_total_ascent' . uniqid();

		$this->joinClause = " INNER JOIN {$wpdb->postmeta} AS {$this->alias} ON ({$wpdb->posts}.ID = {$this->alias}.post_id)";
	}

	/**
	 * Sets up the filter WHERE clause(s).
	 *
	 * This will be added to the running events query to apply the matching criteria, time-of-day, handled by the
	 * custom filter.
	 *
	 * @throws Exception
	 */
	protected function setup_where_clause()
	{
		global $wpdb;

		$range = $this->get_values();
		$min = $range['min'];
		$max = $range['max'];

		$this->whereClause = $wpdb->prepare(
			" AND ({$this->alias}.meta_key = %s) AND (CAST({$this->alias}.meta_value AS SIGNED) BETWEEN %d AND %d) ",
			$this->custom_field,
			$min,
			$max
		);
	}
}
