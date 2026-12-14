<?php

namespace mundophpbb\forumportal\service;

/**
 * Applies the colors chosen in a style appearance extension to the portal page.
 *
 * Supported sources (both optional, injected only when the extension is enabled):
 * - Revolution Appearance (mundophpbb/revolutionappearance) for its style;
 * - SE Appearance (mundophpbb/seappearance) for prosilver Special Edition and its child styles.
 * Both store the same setting keys, so one set of portal rules serves both.
 */
class revolution_appearance
{
	/** @var \mundophpbb\revolutionappearance\service\settings|null */
	protected $settings;

	/** @var \mundophpbb\seappearance\service\settings|null */
	protected $se_settings;

	public function set_settings(\mundophpbb\revolutionappearance\service\settings $settings)
	{
		$this->settings = $settings;
	}

	public function set_se_settings(\mundophpbb\seappearance\service\settings $settings)
	{
		$this->se_settings = $settings;
	}

	/**
	 * @param string $style_path Folder of the active style
	 * @param array  $style      The full user style row; lets SE Appearance match child styles
	 */
	public function stylesheet($style_path, array $style = array())
	{
		$active = $this->active_values((string) $style_path, $style);
		if ($active === null)
		{
			return '';
		}

		list($source, $values) = $active;
		if ($source === 'se')
		{
			return $this->se_stylesheet($values);
		}

		$rules = array();
		$palette = '#phpbb .forumportal-page:not(.forumportal-page--dark-force, .forumportal-page--detected-dark)';
		$cards = ' :is(.forumportal-hero, .forumportal-story, .forumportal-sidecard, .forumportal-custom-html)';
		$sidebar_rows = ' :is(.forumportal-sidebar__block-link, .forumportal-poll__option, .forumportal-contributors__item)';
		$excerpts = ' :is(.forumportal-hero__excerpt, .forumportal-story__excerpt)';
		$text = ' :is(.forumportal-page__title, .forumportal-section-head__title, .forumportal-sidecard__title, '
			. '.forumportal-poll__question, .forumportal-poll__choice-text, .forumportal-poll__status, '
			. '.forumportal-card__stats, .forumportal-authorline, .forumportal-pagination__summary, '
			. '.forumportal-story__excerpt, .forumportal-hero__excerpt)';
		$topic_links = ' :is(.forumportal-hero__title, .forumportal-story__title) a';
		$sidebar_links = ' :is(.forumportal-sidebar__block-link, .forumportal-custom-links__link, .forumportal-poll__title a)';
		$styles = array(
			'page' => array($palette, 'background-color: %s;'),
			'surface' => array($palette . $cards, 'background-color: %s;'),
			'frame' => array($palette . $cards, 'border-color: %s;'),
			'category' => array($palette . ' :is(.forumportal-section-head, .forumportal-sidecard__title)', 'border-bottom-color: %s;'),
			'category_text' => array($palette . ' .forumportal-card__badge', 'color: %s;'),
			'nav' => array($palette . ' .forumportal-topbar', 'background-color: %s;'),
			'row' => array($palette . $sidebar_rows, 'background-color: %s;'),
			'text' => array($palette . ', ' . $palette . $text, 'color: %s;'),
			'link' => array($palette . $topic_links . ', ' . $palette . ' .forumportal-sidebar' . $sidebar_links, 'color: %s !important;'),
			'post_size' => array('#phpbb .forumportal-page' . $excerpts, 'font-size: %spx;'),
		);

		foreach ($styles as $key => list($selector, $declaration))
		{
			if ($values[$key] !== '')
			{
				$rules[] = $selector . ' { ' . sprintf($declaration, $values[$key]) . ' }';
			}
		}

		// Body and heading fonts are loaded by the appearance extension. Keep the portal typography setting authoritative.
		if ($values['heading_font'] !== '')
		{
			$rules[] = '#phpbb .forumportal-page--font-portal :is(h1, h2, h3, h4, h5, h6) { font-family: inherit; }';
		}
		if ($values['base_size'] !== '')
		{
			$rules[] = '#phpbb .forumportal-page .forumportal-sidebar { font-size: calc(1.3 * ' . $values['base_size'] . 'px); }';
		}

		return implode("\n", $rules);
	}

	/**
	 * prosilver SE places the portal inside the white forum frame, so the mapping differs from Revolution:
	 * the portal background follows the frame surface, cards use the forum's panel tone and accents
	 * (buttons, badges) follow the category bar. The Portal nav button is shown on every page, so its
	 * rule is not limited to the portal page.
	 */
	protected function se_stylesheet(array $values)
	{
		$rules = array();
		$page = '#phpbb .forumportal-page:not(.forumportal-page--dark-force, .forumportal-page--detected-dark)';
		$cards = $page . ' :is(.forumportal-hero, .forumportal-story, .forumportal-sidecard, .forumportal-custom-html)';
		$buttons = '#phpbb .forumportal-nav-standard--portal > a.forumportal-nav-button, #phpbb .forumportal-nav-standard--portal > a.forumportal-nav-button:hover, '
			. $page . ' .forumportal-open-board-button, ' . $page . ' .forumportal-open-board-button:hover';
		$text = $page . ', ' . $page . ' :is(.forumportal-page__title, .forumportal-section-head__title, .forumportal-sidecard__title, '
			. '.forumportal-poll__question, .forumportal-poll__choice-text, .forumportal-poll__status, .forumportal-card__stats, '
			. '.forumportal-authorline, .forumportal-pagination__summary, .forumportal-story__excerpt, .forumportal-hero__excerpt)';
		$links = $page . ' :is(.forumportal-hero__title, .forumportal-story__title) a, '
			. $page . ' :is(.forumportal-hero__cta, .forumportal-card__cta), '
			. $page . ' .forumportal-sidebar :is(.forumportal-sidebar__block-link, .forumportal-custom-links__link, .forumportal-poll__title a)';

		if ($values['surface'] !== '')
		{
			$rules[] = $page . ' { background: ' . $values['surface'] . '; }';
		}
		if ($values['row'] !== '')
		{
			$rules[] = $cards . ' { background-color: color-mix(in srgb, ' . $values['row'] . ' 70%, white); }';
			$rules[] = $page . ' :is(.forumportal-sidebar__block-link, .forumportal-poll__option, .forumportal-contributors__item, .forumportal-story__icon) { background-color: ' . $values['row'] . '; }';
		}
		if ($values['frame'] !== '')
		{
			$rules[] = $cards . ' { border-color: ' . $values['frame'] . '; }';
		}
		if ($values['category'] !== '')
		{
			$rules[] = $page . ' :is(.forumportal-section-head, .forumportal-sidecard__title) { border-bottom-color: ' . $values['category'] . '; }';
			$rules[] = $page . ' .forumportal-story__icon { color: ' . $values['category'] . '; }';
			$rules[] = $buttons . ' { background: ' . $values['category'] . '; border-color: ' . $values['category'] . '; }';
			$rules[] = $page . ' .forumportal-card__badge { background: ' . $values['category'] . '; }';
		}
		if ($values['category_text'] !== '')
		{
			$rules[] = $buttons . ', ' . $page . ' .forumportal-card__badge { color: ' . $values['category_text'] . ' !important; }';
		}
		if ($values['nav'] !== '')
		{
			$rules[] = $page . ' .forumportal-topbar { background-color: ' . $values['nav'] . '; }';
		}
		if ($values['text'] !== '')
		{
			$rules[] = $text . ' { color: ' . $values['text'] . '; }';
		}
		if ($values['link'] !== '')
		{
			$rules[] = $links . ' { color: ' . $values['link'] . ' !important; }';
		}
		if ($values['post_size'] !== '')
		{
			$rules[] = '#phpbb .forumportal-page :is(.forumportal-hero__excerpt, .forumportal-story__excerpt) { font-size: ' . $values['post_size'] . 'px; }';
		}
		if ($values['heading_font'] !== '')
		{
			$rules[] = '#phpbb .forumportal-page--font-portal :is(h1, h2, h3, h4, h5, h6) { font-family: inherit; }';
		}
		if ($values['base_size'] !== '')
		{
			$rules[] = '#phpbb .forumportal-page .forumportal-sidebar { font-size: calc(1.3 * ' . $values['base_size'] . 'px); }';
		}

		return implode("\n", $rules);
	}

	/**
	 * [source, settings] of the appearance extension that targets the active style, or null when none applies.
	 */
	protected function active_values($style_path, array $style)
	{
		if ($this->settings !== null && $style_path === \mundophpbb\revolutionappearance\service\settings::STYLE_PATH)
		{
			$values = $this->settings->read();
			return $values['enabled'] ? array('revolution', $values) : null;
		}

		if ($this->se_settings !== null)
		{
			$style = $style ?: array('style_path' => $style_path);
			if ($this->se_settings->is_target_style($style))
			{
				$values = $this->se_settings->read();
				return $values['enabled'] ? array('se', $values) : null;
			}
		}

		return null;
	}
}
