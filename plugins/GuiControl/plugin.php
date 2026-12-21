<?php
require_once('classes/Plugin.php');

class GuiControl extends Plugin {

	/**
	 * Attributes
	 */
	protected $name = 'GuiControl';

	/**
	 * Constructor
	 * Call parent constructor, passing the language that will be used.
	 * @param $language Current phpPgAdmin language. If it was not found in the plugin, English will be used.
	 */
	function __construct($language) {
		parent::__construct($language);
	}

	/**
	 * This method returns the functions that will hook in the phpPgAdmin core.
	 * To include a function just put in the $hooks array the following code:
	 * 'hook' => array('function1', 'function2').
	 *
	 * @return array
	 */
	function get_hooks() {
		return array(
			'toplinks' => array('filter_toplinks'),
			'tabs' => array('filter_tabs'),
			'trail' => array('filter_trail'),
			'navlinks' => array('filter_navlinks'),
			'actionbuttons' => array('filter_actionbuttons'),
			'tree' => array('filter_tree')
		);
	}

	/**
	 * This method returns the functions that will be used as actions.
	 *
	 * @return array
	 */
	function get_actions() {
		return array();
	}

	function filter_toplinks(&$f_params) {
		if (!isset($this->conf['top_links']) || !is_array($this->conf['top_links'])) {
			return;
		}

		$top_links = &$f_params['toplinks'];

		foreach ($this->conf['top_links'] as $link => $enabled) {
			if (isset($top_links[$link]) && $enabled === false) {
				unset($top_links[$link]);
			}
		}
	}

	function filter_tabs(&$f_params) {
		$section = $f_params['section'] ?? '';
		$tabs = &$f_params['tabs'];

		if ($section === '' || !isset($this->conf['tab_links'][$section]) || !is_array($this->conf['tab_links'][$section])) {
			return;
		}

		foreach ($this->conf['tab_links'][$section] as $link => $enabled) {
			if (isset($tabs[$link]) && $enabled === false) {
				unset($tabs[$link]);
			}
		}
	}

	function filter_trail(&$f_params) {
		if (!isset($this->conf['trail_links'])) {
			return;
		}

		if ($this->conf['trail_links'] === false) {
			$f_params['trail'] = array();
		}
	}

	function filter_navlinks(&$f_params) {
		$place = $f_params['place'] ?? '';
		$navlinks = &$f_params['navlinks'];

		if ($place === '' || !isset($this->conf['navlinks'][$place]) || !is_array($this->conf['navlinks'][$place])) {
			return;
		}

		foreach ($this->conf['navlinks'][$place] as $link => $enabled) {
			if (isset($navlinks[$link]) && $enabled === false) {
				unset($navlinks[$link]);
			}
		}
	}

	function filter_actionbuttons(&$f_params) {
		$place = $f_params['place'] ?? '';
		$actions = &$f_params['actionbuttons'];

		if ($place === '' || !isset($this->conf['actionbuttons'][$place]) || !is_array($this->conf['actionbuttons'][$place])) {
			return;
		}

		foreach ($this->conf['actionbuttons'][$place] as $link => $enabled) {
			if (isset($actions[$link]) && $enabled === false) {
				unset($actions[$link]);
			}
		}
	}

	function filter_tree(&$f_params = null) {
		return;
	}
}
?>