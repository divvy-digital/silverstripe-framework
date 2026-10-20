<?php

class ModelAdminTest extends FunctionalTest {
	protected static $fixture_file = 'ModelAdminTest.yml';

	protected $extraDataObjects = array(
		'ModelAdminTest_Admin',
		'ModelAdminTest_Contact',
		'ModelAdminTest_Player'
	);

	public function testModelAdminOpens() {
		$this->autoFollowRedirection = false;
		$this->logInAs('admin');
		$this->assertTrue((bool)Permission::check("ADMIN"));
		$this->assertEquals(200, $this->get('ModelAdminTest_Admin')->getStatusCode());
	}

	public function testUnknownModelClassAnswers404AndWarns() {
		$this->routeModelClassToTestAdmin();
		$this->autoFollowRedirection = false;
		$this->logInAs('admin');
		$this->assertEquals(200, $this->get('modeladmintest/ModelAdminTest_Contact')->getStatusCode());

		$events = array();
		$response = $this->getWithLogCapture('modeladmintest/xmlrpc.php', $events);
		$this->assertEquals(404, $response->getStatusCode());
		$this->assertCount(1, $events);
		$this->assertEquals(SS_Log::WARN, $events[0]['priority']);
		$this->assertContains('Unknown model class', $events[0]['message']['errstr']);
	}

	public function testUnknownModelClassRedirectsAnonymousVisitorToLogin() {
		$this->routeModelClassToTestAdmin();
		$this->autoFollowRedirection = false;

		$events = array();
		$response = $this->getWithLogCapture('modeladmintest/xmlrpc.php', $events);
		$this->assertEquals(302, $response->getStatusCode());
		$this->assertContains('Security/login', $response->getHeader('Location'));
		$this->assertCount(0, $events);
	}

	public function testExportFieldsDefaultIsSummaryFields() {
		$admin = new ModelAdminTest_Admin();
		$admin->modelClass = 'ModelAdminTest_Contact';
		$this->assertEquals($admin->getExportFields(), singleton('ModelAdminTest_Contact')->summaryFields());
	}

	public function testExportFieldsOverloadedMethod() {
		$admin = new ModelAdminTest_PlayerAdmin();
		$admin->modelClass = 'ModelAdminTest_Player';
		$this->assertEquals($admin->getExportFields(), array(
			'Name' => 'Name',
			'Position' => 'Position'
		));
	}

	/**
	 * Route modeladmintest/ to ModelAdminTest_Admin with the ModelAdmin url_rule, so the
	 * ModelClass URL param reaches init() the way AdminRootController passes it under /admin.
	 */
	protected function routeModelClassToTestAdmin() {
		Config::inst()->update('Director', 'rules', array(
			'modeladmintest//$ModelClass/$Action' => 'ModelAdminTest_Admin'
		));
	}

	/**
	 * Request $url and collect every SS_Log event of WARN or higher it writes into $events,
	 * leaving the writers already registered in place.
	 */
	protected function getWithLogCapture($url, &$events) {
		require_once 'Zend/Log/Writer/Mock.php';
		$writer = new Zend_Log_Writer_Mock();
		SS_Log::add_writer($writer, SS_Log::WARN, '<=');
		try {
			$response = $this->get($url);
		} finally {
			SS_Log::remove_writer($writer);
		}
		$events = $writer->events;

		return $response;
	}

}

class ModelAdminTest_Admin extends ModelAdmin implements TestOnly {
	private static $url_segment = 'testadmin';

	private static $managed_models = array(
		'ModelAdminTest_Contact',
	);
}
class ModelAdminTest_PlayerAdmin extends ModelAdmin implements TestOnly {
	private static $url_segment = 'testadmin';

	private static $managed_models = array(
		'ModelAdminTest_Player'
	);

	public function getExportFields() {
		return array(
			'Name' => 'Name',
			'Position' => 'Position'
		);
	}
}
class ModelAdminTest_Contact extends DataObject implements TestOnly {
	private static $db = array(
		'Name' => 'Varchar',
		'Phone' => 'Varchar',
	);
	private static $summary_fields = array(
		'Name' => 'Name',
		'Phone' => 'Phone'
	);
}
class ModelAdminTest_Player extends DataObject implements TestOnly {
	private static $db = array(
		'Name' => 'Varchar',
		'Position' => 'Varchar',
	);
	private static $has_one = array(
		'Contact' => 'ModelAdminTest_Contact'
	);
}
