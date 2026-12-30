<?php defined('BLUDIT') or die('Bludit CMS.');

class pluginAutomatio extends Plugin
{
	public function init()
	{
		$this->dbFields = array(
			'apiKey' => ''
		);
	}

	private function key()
	{
		$key = getenv('AUTOMATIO_API_KEY');
		return is_string($key) && $key !== '' ? $key : (string) $this->getValue('apiKey', false);
	}

	// Settings
	// ----------------------------------------------------------------------------

	public function form()
	{
		$saved = $this->key() !== '';

		$html  = '<div class="alert alert-primary" role="alert">' . $this->description() . '</div>';
		$html .= '<div>';
		$html .= '<label for="automatioKey">API key</label>';
		// The saved key is never sent back to a browser.
		$html .= '<input id="automatioKey" name="apiKey" type="text" dir="ltr" autocomplete="off" spellcheck="false" style="-webkit-text-security:disc" value="" placeholder="' . ($saved ? 'A key is saved. Type a new one to replace it.' : 'aut_...') . '">';
		$html .= '<span class="tip">Make a key with agent runs switched on at <a href="https://automatio.ai/integrations?tab=api-keys" target="_blank" rel="noopener">automatio.ai/integrations</a> and give it a credit limit. The key is checked before it is saved. Each use spends credits of the key\'s owner.</span>';
		$html .= '</div>';
		if ($saved) {
			$html .= '<div><label><input name="removeKey" type="checkbox" value="1" style="width:auto"> Remove the saved key</label></div>';
			$html .= '<p><a href="' . HTML_PATH_ADMIN_ROOT . 'plugin/' . $this->className() . '">Open the research page</a></p>';
		}
		return $html;
	}

	public function post()
	{
		$key = isset($_POST['apiKey']) && is_string($_POST['apiKey']) ? trim($_POST['apiKey']) : '';
		if ($key !== '') {
			require_once $this->phpPath() . 'lib/autoload.php';
			try {
				(new Automatio\Client($key, null, 'bludit'))->key();
			} catch (Automatio\AutomatioException $e) {
				Alert::set('The key was not saved. ' . Sanitize::html($e->getMessage()), ALERT_STATUS_FAIL);
				Redirect::page('configure-plugin/' . $this->className());
			}
			return $this->setField('apiKey', $key);
		}
		if (!empty($_POST['removeKey'])) {
			return $this->setField('apiKey', '');
		}
		return true;
	}

	// Research page, for administrators and editors
	// ----------------------------------------------------------------------------

	public function adminSidebar()
	{
		if ($this->key() === '' || !checkRole(array('admin', 'editor'), false)) {
			return '';
		}
		return '<a class="nav-link" href="' . HTML_PATH_ADMIN_ROOT . 'plugin/' . $this->className() . '"><span class="fa fa-search"></span>Research</a>';
	}

	public function adminController()
	{
		global $layout;

		checkRole(array('admin', 'editor'));
		$layout['title'] = 'Research with Automatio - Bludit';

		// Bludit has checked the CSRF token of every POST before this line.
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			return;
		}
		require_once $this->phpPath() . 'lib/autoload.php';
		$key = $this->key();
		$desk = new Automatio\Desk(new Automatio\Client($key, null, 'bludit'), $key, (string) Session::get('username'), array($this, 'saveDraft'));
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		exit(json_encode($desk->handle($_POST), JSON_INVALID_UTF8_SUBSTITUTE));
	}

	public function adminView()
	{
		global $security;

		$html = '<h2 class="mt-0 mb-3"><span class="fa fa-search" style="font-size:0.9em"></span> Research with Automatio</h2>';
		if ($this->key() === '') {
			return $html . '<p>An administrator adds an API key in the settings of this plugin first.</p>';
		}
		$fields = json_encode(array('tokenCSRF' => $security->getTokenCSRF()));
		$path = $this->domainPath() . 'lib/resources/';
		$html .= '<link rel="stylesheet" href="' . $path . 'desk.css?version=' . $this->version() . '">';
		$html .= '<div data-automatio-desk data-draft="1" data-url="' . HTML_PATH_ADMIN_ROOT . 'plugin/' . $this->className() . '" data-fields="' . Sanitize::html($fields) . '"></div>';
		$html .= '<script src="' . $path . 'desk.js?version=' . $this->version() . '"></script>';
		return $html;
	}

	public function saveDraft($title, $html, $markdown)
	{
		$key = createPage(array(
			'title' => $title,
			'content' => $html,
			'type' => 'draft',
			'uuid' => md5(uniqid('', true))
		));
		if (!$key) {
			throw new Automatio\AutomatioException('Bludit did not save the page.', 400);
		}
		return array('url' => HTML_PATH_ADMIN_ROOT . 'edit-content/' . $key, 'message' => 'Saved as a draft. Nobody sees it until you publish it.');
	}
}
