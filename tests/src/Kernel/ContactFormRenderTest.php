<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_theme\Kernel;

use Drupal\Core\Site\Settings;
use Drupal\Tests\oe_contact_forms\Kernel\ContactFormTestBase;
use Drupal\contact\Entity\ContactForm;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Tests that our contact forms renders with ecl markup.
 *
 * @group batch4
 */
class ContactFormRenderTest extends ContactFormTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'oe_theme_helper',
    'oe_time_caching',
    'breakpoint',
    'responsive_image',
    'image',
    'oe_theme_contact_forms',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['system', 'image', 'responsive_image', 'contact']);
    $this->container->get('theme_installer')->install(['oe_theme']);
    \Drupal::service('plugin.manager.sdc')->clearCachedDefinitions();
    $this->config('system.theme')->set('default', 'oe_theme')->save();
    $this->container->set('theme.registry', NULL);

    // Skip the node_modules directory during the template scanning, otherwise
    // the ECL templates with the same name, such as select.html.twig, could
    // override the theme ones.
    $settings = Settings::getAll();
    $settings['file_scan_ignore_directories'] = ['node_modules', 'ecl-build', 'ecl_components'];
    new Settings($settings);
  }

  /**
   * Tests that corporate contact form is rendered with the correct ECL markup.
   */
  public function testContactForm(): void {
    $contact_form = ContactForm::create(['id' => 'oe_contact_form']);
    $contact_form->setThirdPartySetting('oe_contact_forms', 'is_corporate_form', TRUE);
    $contact_form->setThirdPartySetting('oe_contact_forms', 'header', 'this is a test header');
    $privacy_url = 'http://example.net';
    $contact_form->setThirdPartySetting('oe_contact_forms', 'privacy_policy', $privacy_url);
    $optional_selected = ['oe_telephone' => 'oe_telephone'];
    $contact_form->setThirdPartySetting('oe_contact_forms', 'optional_fields', $optional_selected);
    $topics = [
      [
        'topic_name' => 'Topic name',
        'topic_email_address' => 'topic@emailaddress.com',
      ],
    ];
    $contact_form->setThirdPartySetting('oe_contact_forms', 'topics', $topics);
    $contact_form->save();

    /** @var \Drupal\contact\MessageInterface $contact_message */
    $message = $this->container->get('entity_type.manager')->getStorage('contact_message')->create([
      'contact_form' => $contact_form->id(),
      'name' => 'sender_name',
      'mail' => 'test@example.com',
      'subject' => 'subject',
      'message' => 'welcome_message',
      'oe_telephone' => '0123456',
      'oe_topic' => 'Topic name',
    ]);

    /** @var \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager */
    $entity_type_manager = $this->container->get('entity_type.manager');

    $form = $this->container->get('entity.form_builder')->getForm($message, 'corporate_default');
    $crawler = new Crawler($this->render($form));

    $actual = $crawler->filter('p.ecl-u-type-paragraph');
    $this->assertCount(1, $actual);
    $privacy_label = $crawler->filter('fieldset.ecl-form-group div.ecl-checkbox--single');
    $this->assertCount(1, $privacy_label);
    // Assert the required attribute is set only on the form controls, not on
    // their ECL form group wrappers.
    $this->assertCount(1, $crawler->filter('input[name="privacy_policy"][required]'));
    $this->assertCount(1, $crawler->filter('select[name="oe_topic"][required]'));
    $this->assertCount(0, $crawler->filter('div[required], fieldset[required], fieldset[type], div[aria-required], fieldset[aria-required]'));
    $this->assertEquals('I have read and agree with the personal data protection terms', $privacy_label->filter('.ecl-checkbox__text')->text());
    // Assert the required fields are visually marked with the ECL text.
    $this->assertEquals('(required)', $privacy_label->filter('label .ecl-form-label__required')->text());
    $this->assertEquals('(required)', $crawler->filter('label[for="edit-oe-topic"] > .ecl-form-label__required')->text());
    $this->assertEquals('(required)', $crawler->filter('label[for="edit-subject-0-value"] > .ecl-form-label__required')->text());
    $this->assertCount(0, $crawler->filter('label[for="edit-oe-telephone-0-value"] .ecl-form-label__required'));
    $this->assertCount(0, $crawler->filter('.form-required'));
    $privacy_link = $crawler->filter('.ecl-u-ml-2xs.ecl-link.ecl-link--default');
    $this->assertCount(1, $privacy_link);
    $this->assertEquals('personal data protection terms', $privacy_link->text());
    $actual = $crawler->filter('.ecl-u-mv-m');
    $this->assertCount(7, $actual);
    $telephone = $crawler->filter('.field--name-oe-telephone input');
    $this->assertEquals($telephone->attr('size'), 60);
    $this->assertStringContainsString('ecl-text-input', $telephone->attr('class'));

    /** @var \Drupal\Core\Messenger\MessengerInterface $messenger */
    $messenger = $this->container->get('messenger');

    $full_view = $entity_type_manager->getViewBuilder('contact_message')->view($message, 'full');
    $messenger->addMessage($full_view);
    $messages = $messenger->messagesByType('status');
    $html = $this->render($messages);
    $crawler = new Crawler($html);

    $actual = $crawler->filter('div.ecl-description-list--horizontal dl.ecl-description-list__content');
    $this->assertCount(1, $actual);
    $actual = $crawler->filter('dt.ecl-description-list__term');
    $this->assertCount(6, $actual);
    $actual = $crawler->filter('dd.ecl-description-list__definition');
    $this->assertCount(6, $actual);
  }

}
