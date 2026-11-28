<?php

namespace modules\console\controllers;

use Craft;
use craft\base\FieldInterface;
use craft\ckeditor\Field as CkeditorField;
use craft\console\Controller;
use craft\elements\Asset;
use craft\elements\Entry;
use craft\elements\GlobalSet;
use craft\elements\Tag;
use craft\enums\PropagationMethod;
use craft\fieldlayoutelements\assets\AltField;
use craft\fieldlayoutelements\assets\AssetTitleField;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\fields\Assets;
use craft\fields\Date;
use craft\fields\Dropdown;
use craft\fields\Email;
use craft\fields\Entries;
use craft\fields\Lightswitch;
use craft\fields\Link;
use craft\fields\Matrix;
use craft\fields\PlainText;
use craft\fields\Table;
use craft\fields\Tags;
use craft\fs\Local;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use craft\models\TagGroup;
use craft\models\Volume;
use yii\base\Exception;
use yii\console\ExitCode;

/**
 * Scaffolds the portfolio content model and (optionally) starter content.
 *
 *   ddev craft portfolio/setup/schema   – fields, sections, entry types, volumes, globals
 *   ddev craft portfolio/setup/seed     – placeholder content so every template renders
 *
 * Both commands are idempotent: anything that already exists (by handle) is left alone.
 * Once run, everything lives in config/project/*.yaml, which is the real source of truth.
 */
class SetupController extends Controller
{
    public $defaultAction = 'schema';

    // ---------------------------------------------------------------------
    // Schema
    // ---------------------------------------------------------------------

    public function actionSchema(): int
    {
        // Filesystems + volumes
        $imagesVol = $this->volume('images', 'Images', 'uploads/images');
        $docsVol = $this->volume('documents', 'Documents', 'uploads/documents');

        // Tag group for tech stack
        $techGroup = $this->tagGroup('technologies', 'Technologies');

        // --- Shared fields -------------------------------------------------
        $this->field(PlainText::class, 'summary', 'Summary', [
            'multiline' => true,
            'initialRows' => 3,
            'instructions' => 'A short, one–two sentence description used on cards and in meta descriptions.',
        ]);
        $this->field(PlainText::class, 'heading', 'Heading');
        $this->field(PlainText::class, 'intro', 'Intro', ['multiline' => true, 'initialRows' => 3]);
        $this->field(CkeditorField::class, 'richText', 'Rich Text', [
            'toolbar' => [
                'heading', '|', 'bold', 'italic', 'link', 'code', '|',
                'bulletedList', 'numberedList', 'blockQuote', 'codeBlock', 'horizontalLine', '|', 'sourceEditing',
            ],
            'headingLevels' => [2, 3, 4],
        ]);
        $this->field(Assets::class, 'featuredImage', 'Featured Image', [
            'sources' => ["volume:$imagesVol->uid"],
            'defaultUploadLocationSource' => "volume:$imagesVol->uid",
            'restrictFiles' => true,
            'allowedKinds' => ['image'],
            'maxRelations' => 1,
            'viewMode' => 'large',
        ]);
        $this->field(Assets::class, 'gallery', 'Gallery', [
            'sources' => ["volume:$imagesVol->uid"],
            'defaultUploadLocationSource' => "volume:$imagesVol->uid",
            'restrictFiles' => true,
            'allowedKinds' => ['image'],
            'viewMode' => 'large',
            'instructions' => 'Screenshots shown at the bottom of the project page.',
        ]);
        $this->field(Assets::class, 'singleImage', 'Image', [
            'sources' => ["volume:$imagesVol->uid"],
            'defaultUploadLocationSource' => "volume:$imagesVol->uid",
            'restrictFiles' => true,
            'allowedKinds' => ['image'],
            'maxRelations' => 1,
            'viewMode' => 'large',
        ]);
        $this->field(Assets::class, 'resumeFile', 'Résumé (PDF)', [
            'sources' => ["volume:$docsVol->uid"],
            'defaultUploadLocationSource' => "volume:$docsVol->uid",
            'restrictFiles' => true,
            'allowedKinds' => ['pdf', 'word'],
            'maxRelations' => 1,
        ]);
        $this->field(PlainText::class, 'caption', 'Caption');
        $this->field(PlainText::class, 'quoteText', 'Quote', ['multiline' => true, 'initialRows' => 3]);
        $this->field(PlainText::class, 'attribution', 'Attribution');
        $this->field(Link::class, 'websiteLink', 'Website', ['types' => ['url']]);

        // --- Experience fields ----------------------------------------------
        $this->field(Dropdown::class, 'engagementType', 'Engagement Type', [
            'instructions' => 'How this shows up to visitors — as your current job, a past job, freelance, or personal work.',
            'options' => [
                ['label' => 'Current Role', 'value' => 'current', 'default' => true],
                ['label' => 'Previous Role', 'value' => 'previous', 'default' => false],
                ['label' => 'Freelance', 'value' => 'freelance', 'default' => false],
                ['label' => 'Personal', 'value' => 'personal', 'default' => false],
            ],
        ]);
        $this->field(PlainText::class, 'jobTitle', 'Job Title', ['instructions' => 'e.g. Full Stack Developer']);
        $this->field(Date::class, 'startDate', 'Start Date', ['showDate' => true, 'showTime' => false]);
        $this->field(Date::class, 'endDate', 'End Date', [
            'showDate' => true,
            'showTime' => false,
            'instructions' => 'Leave blank if this is ongoing.',
        ]);
        $this->field(PlainText::class, 'workLocation', 'Location', ['instructions' => 'e.g. Remote, or Pittsburgh, PA']);

        // Experience section (needed before the Project Type relation field)
        $experienceType = $this->entryType('experience', 'Experience', [
            'Content' => [
                ['__title__', ['label' => 'Company / Client', 'instructions' => 'e.g. Artisan Digital Media, or Freelance']],
                ['engagementType', ['required' => true]],
                ['jobTitle'],
                ['startDate', ['width' => 50]],
                ['endDate', ['width' => 50]],
                ['workLocation', ['width' => 50]],
                ['websiteLink', ['width' => 50]],
                ['summary', ['label' => 'Description', 'instructions' => 'What you do / did here. Shown on the About page timeline.']],
            ],
        ], ['icon' => 'briefcase']);
        $experienceSection = $this->section('experience', 'Experience', Section::TYPE_STRUCTURE, [$experienceType], null, null);

        // --- Project fields -------------------------------------------------
        $this->field(Entries::class, 'projectType', 'Project Type', [
            'instructions' => 'Where this work was done. Add new options under Entries → Experience.',
            'sources' => ["section:$experienceSection->uid"],
            'maxRelations' => 1,
            'selectionLabel' => 'Choose a project type',
        ]);
        $this->field(PlainText::class, 'clientName', 'Client', [
            'instructions' => 'Optional — the client or brand this was built for (useful for agency & freelance work).',
        ]);
        $this->field(PlainText::class, 'projectRole', 'My Role', ['instructions' => 'e.g. Lead Developer, Back-end, Design & Build']);
        $this->field(Tags::class, 'technologies', 'Technologies', [
            'source' => "taggroup:$techGroup->uid",
            'instructions' => 'Craft CMS, Laravel, Vue, Tailwind…',
        ]);
        $this->field(Link::class, 'liveUrl', 'Live Site', ['types' => ['url']]);
        $this->field(Link::class, 'repoUrl', 'Repository', ['types' => ['url']]);
        $this->field(Date::class, 'completedDate', 'Completed', ['showDate' => true, 'showTime' => false]);
        $this->field(Lightswitch::class, 'featured', 'Featured', [
            'instructions' => 'Show this project on the homepage.',
            'onLabel' => 'Featured',
        ]);

        // Matrix content builder
        $textBlock = $this->entryType('blockText', 'Text', ['Content' => [['richText']]], [
            'hasTitleField' => false, 'showSlugField' => false, 'icon' => 'paragraph',
        ]);
        $imageBlock = $this->entryType('blockImage', 'Image', ['Content' => [['singleImage', ['required' => true]], ['caption']]], [
            'hasTitleField' => false, 'showSlugField' => false, 'icon' => 'image',
        ]);
        $quoteBlock = $this->entryType('blockQuote', 'Quote', ['Content' => [['quoteText', ['required' => true]], ['attribution']]], [
            'hasTitleField' => false, 'showSlugField' => false, 'icon' => 'quote-left',
        ]);
        $this->field(Matrix::class, 'contentBlocks', 'Case Study', [
            'instructions' => 'Write up the project: the problem, your approach, results. Mix text, images and quotes.',
            'viewMode' => Matrix::VIEW_MODE_BLOCKS,
            'createButtonLabel' => 'Add block',
        ], function (Matrix $field) use ($textBlock, $imageBlock, $quoteBlock) {
            $field->setEntryTypes([$textBlock, $imageBlock, $quoteBlock]);
        });

        // --- Page fields ----------------------------------------------------
        $this->field(Table::class, 'skills', 'Skills', [
            'instructions' => 'Grouped skills shown on the About page.',
            'addRowLabel' => 'Add a skill group',
            'columns' => [
                'col1' => ['heading' => 'Group', 'handle' => 'group', 'type' => 'singleline', 'width' => '30%'],
                'col2' => ['heading' => 'Skills (comma separated)', 'handle' => 'items', 'type' => 'singleline', 'width' => ''],
            ],
            'defaults' => [],
        ]);
        $this->field(PlainText::class, 'successMessage', 'Success Message', [
            'instructions' => 'Shown after someone sends the contact form.',
        ]);

        // --- Globals fields -------------------------------------------------
        $this->field(PlainText::class, 'tagline', 'Tagline', ['instructions' => 'e.g. Full Stack Web Developer']);
        $this->field(Email::class, 'contactEmail', 'Public Email');
        $this->field(Lightswitch::class, 'availableForWork', 'Available for Work', ['onLabel' => 'Available']);
        $this->field(PlainText::class, 'availabilityNote', 'Availability Note', [
            'instructions' => 'e.g. Open to select freelance projects.',
        ]);
        $this->field(Table::class, 'socialLinks', 'Social Links', [
            'addRowLabel' => 'Add a link',
            'columns' => [
                'col1' => ['heading' => 'Label', 'handle' => 'label', 'type' => 'singleline', 'width' => '30%'],
                'col2' => ['heading' => 'URL', 'handle' => 'url', 'type' => 'url', 'width' => ''],
            ],
            'defaults' => [],
        ]);

        // --- Entry types & sections -----------------------------------------
        $projectType = $this->entryType('project', 'Project', [
            'Overview' => [
                ['__title__'],
                ['projectType', ['required' => true, 'width' => 50]],
                ['clientName', ['width' => 50]],
                ['summary', ['required' => true]],
                ['featuredImage'],
                ['featured', ['width' => 25]],
                ['completedDate', ['width' => 25]],
                ['projectRole', ['width' => 50]],
                ['technologies'],
                ['liveUrl', ['width' => 50]],
                ['repoUrl', ['width' => 50]],
            ],
            'Case Study' => [
                ['contentBlocks'],
                ['gallery'],
            ],
        ], ['icon' => 'code']);
        $this->section('projects', 'Projects', Section::TYPE_STRUCTURE, [$projectType], 'projects/{slug}', 'projects/_entry');

        $homeType = $this->entryType('home', 'Home', [
            'Content' => [
                ['__title__'],
                ['heading', ['label' => 'Hero Heading', 'instructions' => 'The big line at the top of the homepage.']],
                ['intro', ['label' => 'Hero Intro']],
            ],
        ], ['icon' => 'house']);
        $this->section('home', 'Home', Section::TYPE_SINGLE, [$homeType], '__home__', 'index');

        $aboutType = $this->entryType('about', 'About', [
            'Content' => [
                ['__title__'],
                ['heading', ['label' => 'Heading']],
                ['intro', ['label' => 'Lead Paragraph']],
                ['featuredImage', ['label' => 'Portrait']],
                ['richText', ['label' => 'Bio']],
            ],
            'Skills & Résumé' => [
                ['skills'],
                ['resumeFile'],
            ],
        ], ['icon' => 'user']);
        $this->section('about', 'About', Section::TYPE_SINGLE, [$aboutType], 'about', 'about');

        $contactType = $this->entryType('contact', 'Contact', [
            'Content' => [
                ['__title__'],
                ['heading'],
                ['intro'],
                ['successMessage'],
            ],
        ], ['icon' => 'envelope']);
        $this->section('contact', 'Contact', Section::TYPE_SINGLE, [$contactType], 'contact', 'contact');

        $this->globalSet('siteInfo', 'Site Info', [
            'Content' => [
                ['tagline'],
                ['contactEmail', ['width' => 50]],
                ['workLocation', ['width' => 50]],
                ['availableForWork', ['width' => 50]],
                ['availabilityNote', ['width' => 50]],
                ['socialLinks'],
            ],
        ]);

        $this->stdout("\nSchema ready.\n");
        return ExitCode::OK;
    }

    // ---------------------------------------------------------------------
    // Seed content
    // ---------------------------------------------------------------------

    public function actionSeed(): int
    {
        $entries = Craft::$app->getEntries();

        // Experience
        $exp = [];
        $exp['adm'] = $this->seedEntry('experience', 'artisan-digital-media', 'Artisan Digital Media', [
            'engagementType' => 'current',
            'jobTitle' => 'Full Stack Developer',
            'startDate' => new \DateTime('2024-01-01'),
            'workLocation' => 'Remote',
            'summary' => 'Building and maintaining Craft CMS and custom web applications for agency clients — from information architecture and content modelling to deployment.',
        ]);
        $exp['prev'] = $this->seedEntry('experience', 'previous-company', 'Previous Company', [
            'engagementType' => 'previous',
            'jobTitle' => 'Web Developer',
            'startDate' => new \DateTime('2021-06-01'),
            'endDate' => new \DateTime('2023-12-01'),
            'workLocation' => 'Hybrid',
            'summary' => 'Placeholder — rename this entry to a past employer, or delete it.',
        ]);
        $exp['freelance'] = $this->seedEntry('experience', 'freelance', 'Freelance', [
            'engagementType' => 'freelance',
            'jobTitle' => 'Independent Developer',
            'startDate' => new \DateTime('2020-01-01'),
            'summary' => 'Websites and web apps for small businesses and individuals.',
        ]);

        // Projects
        $projects = [
            ['agency-site-rebuild', 'Agency Site Rebuild', 'adm', 'Sample Client Co.', true, '2025-09-01',
                'A placeholder case study: a content-heavy marketing site rebuilt on Craft CMS with a flexible page builder.',
                ['Craft CMS', 'Twig', 'Tailwind CSS', 'Alpine.js'], 'Lead Developer'],
            ['booking-platform', 'Booking Platform', 'freelance', 'Local Studio', true, '2024-05-01',
                'A placeholder case study: an online booking and payments flow for a small studio.',
                ['Laravel', 'Vue', 'MySQL', 'Stripe'], 'Design & Build'],
            ['internal-dashboard', 'Internal Reporting Dashboard', 'prev', null, true, '2023-03-01',
                'A placeholder case study: a reporting dashboard that replaced a tangle of spreadsheets.',
                ['PHP', 'JavaScript', 'PostgreSQL'], 'Full Stack Developer'],
        ];
        foreach ($projects as [$slug, $title, $expKey, $client, $featured, $date, $summary, $tech, $role]) {
            $this->seedEntry('projects', $slug, $title, [
                'projectType' => [$exp[$expKey]->id],
                'clientName' => $client,
                'featured' => $featured,
                'completedDate' => new \DateTime($date),
                'summary' => $summary,
                'projectRole' => $role,
                'technologies' => array_map(fn($t) => $this->tag('technologies', $t)->id, $tech),
                'liveUrl' => ['type' => 'url', 'value' => 'https://example.com'],
                'contentBlocks' => [
                    'new1' => ['type' => 'blockText', 'fields' => [
                        'richText' => '<h2>The challenge</h2><p>Replace this with what the client needed and why. Keep it concrete — what was broken, slow, or missing?</p><h2>The approach</h2><p>Describe the stack, architecture decisions, and anything you are proud of.</p>',
                    ]],
                    'new2' => ['type' => 'blockQuote', 'fields' => [
                        'quoteText' => 'An optional pull quote or client testimonial goes here.',
                        'attribution' => 'Client Name, Title',
                    ]],
                    'new3' => ['type' => 'blockText', 'fields' => [
                        'richText' => '<h2>The result</h2><p>Outcomes, metrics, and lessons learned.</p>',
                    ]],
                ],
            ]);
        }

        // Singles
        $this->seedSingle('home', [
            'heading' => 'I build fast, maintainable websites and web applications.',
            'intro' => 'Full stack developer at Artisan Digital Media, working mostly with Craft CMS, PHP and modern JavaScript. Occasionally available for freelance work.',
        ]);
        $this->seedSingle('about', [
            'heading' => 'About me',
            'intro' => 'I’m a full stack web developer who cares about clean code, clear content models, and sites that are a pleasure to edit.',
            'richText' => '<p>Replace this with your story — how you got into development, what kind of problems you like solving, and what you do when you’re away from the keyboard.</p><p>Edit this page in the control panel under <strong>Entries → About</strong>.</p>',
            'skills' => [
                ['group' => 'Back end', 'items' => 'PHP, Craft CMS, Laravel, MySQL, PostgreSQL, REST & GraphQL APIs'],
                ['group' => 'Front end', 'items' => 'HTML, CSS, JavaScript, TypeScript, Vue, Tailwind CSS'],
                ['group' => 'Tooling', 'items' => 'Git, DDEV, Docker, CI/CD, Linux'],
            ],
        ]);
        $this->seedSingle('contact', [
            'heading' => 'Let’s work together',
            'intro' => 'Have a project in mind, or just want to say hello? Send me a message and I’ll get back to you within a couple of days.',
            'successMessage' => 'Thanks — your message is on its way. I’ll be in touch soon.',
        ]);

        // Globals
        $globals = Craft::$app->getGlobals()->getSetByHandle('siteInfo');
        if ($globals) {
            $globals->setFieldValues([
                'tagline' => 'Full Stack Web Developer',
                'contactEmail' => 'hello@example.com',
                'workLocation' => 'United States',
                'availableForWork' => true,
                'availabilityNote' => 'Open to select freelance projects',
                'socialLinks' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/'],
                    ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/'],
                ],
            ]);
            Craft::$app->getElements()->saveElement($globals);
        }

        $this->stdout("\nSeed content ready.\n");
        return ExitCode::OK;
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function field(string $class, string $handle, string $name, array $config = [], ?callable $configure = null): FieldInterface
    {
        $fields = Craft::$app->getFields();
        if ($existing = $fields->getFieldByHandle($handle)) {
            return $existing;
        }
        /** @var FieldInterface $field */
        $field = $fields->createField(['type' => $class, 'handle' => $handle, 'name' => $name] + $config);
        if ($configure) {
            $configure($field);
        }
        if (!$fields->saveField($field)) {
            throw new Exception("Couldn’t save field $handle: " . implode(', ', $field->getFirstErrors()));
        }
        $this->stdout("  + field $handle\n");
        return $field;
    }

    /**
     * @param array<string, array> $tabs  tab name => list of [fieldHandle|'__title__', elementConfig]
     */
    private function layout(string $elementType, array $tabs, bool $withTitle = true): FieldLayout
    {
        $fields = Craft::$app->getFields();
        $layout = new FieldLayout(['type' => $elementType]);
        $tabModels = [];
        foreach ($tabs as $tabName => $items) {
            $tab = new FieldLayoutTab(['name' => $tabName, 'layout' => $layout]);
            $elements = [];
            foreach ($items as $item) {
                [$handle, $config] = $item + [1 => []];
                if ($handle === '__title__') {
                    if ($withTitle) {
                        $elements[] = new EntryTitleField($config);
                    }
                    continue;
                }
                $field = $fields->getFieldByHandle($handle) ?? throw new Exception("Missing field $handle");
                $elements[] = new CustomField($field, $config);
            }
            $tab->setElements($elements);
            $tabModels[] = $tab;
        }
        $layout->setTabs($tabModels);
        return $layout;
    }

    private function entryType(string $handle, string $name, array $tabs, array $config = []): EntryType
    {
        $entries = Craft::$app->getEntries();
        if ($existing = $entries->getEntryTypeByHandle($handle)) {
            return $existing;
        }
        $type = new EntryType(['handle' => $handle, 'name' => $name] + $config);
        $type->setFieldLayout($this->layout(Entry::class, $tabs, $type->hasTitleField));
        if (!$entries->saveEntryType($type)) {
            throw new Exception("Couldn’t save entry type $handle: " . implode(', ', $type->getFirstErrors()));
        }
        $this->stdout("  + entry type $handle\n");
        return $type;
    }

    private function section(string $handle, string $name, string $type, array $entryTypes, ?string $uri, ?string $template): Section
    {
        $entries = Craft::$app->getEntries();
        if ($existing = $entries->getSectionByHandle($handle)) {
            return $existing;
        }
        $section = new Section([
            'handle' => $handle,
            'name' => $name,
            'type' => $type,
            'enableVersioning' => true,
            'propagationMethod' => PropagationMethod::All,
            'maxLevels' => $type === Section::TYPE_STRUCTURE ? 1 : null,
        ]);
        $section->setEntryTypes($entryTypes);
        $siteSettings = [];
        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            $siteSettings[$site->id] = new Section_SiteSettings([
                'siteId' => $site->id,
                'enabledByDefault' => true,
                'hasUrls' => $uri !== null,
                'uriFormat' => $uri,
                'template' => $template,
            ]);
        }
        $section->setSiteSettings($siteSettings);
        if (!$entries->saveSection($section)) {
            throw new Exception("Couldn’t save section $handle: " . implode(', ', $section->getFirstErrors()));
        }
        $this->stdout("  + section $handle\n");
        return $section;
    }

    private function volume(string $handle, string $name, string $subpath): Volume
    {
        $volumes = Craft::$app->getVolumes();
        if ($existing = $volumes->getVolumeByHandle($handle)) {
            return $existing;
        }
        $fsService = Craft::$app->getFs();
        if (!$fsService->getFilesystemByHandle($handle)) {
            $fs = $fsService->createFilesystem([
                'type' => Local::class,
                'name' => $name,
                'handle' => $handle,
                'hasUrls' => true,
                'url' => "@web/$subpath",
                'settings' => ['path' => "@webroot/$subpath"],
            ]);
            if (!$fsService->saveFilesystem($fs)) {
                throw new Exception("Couldn’t save filesystem $handle: " . implode(', ', $fs->getFirstErrors()));
            }
        }
        $volume = new Volume(['name' => $name, 'handle' => $handle]);
        $volume->setFsHandle($handle);
        $layout = new FieldLayout(['type' => Asset::class]);
        $tab = new FieldLayoutTab(['name' => 'Content', 'layout' => $layout]);
        $tab->setElements([new AssetTitleField(), new AltField()]);
        $layout->setTabs([$tab]);
        $volume->setFieldLayout($layout);
        if (!$volumes->saveVolume($volume)) {
            throw new Exception("Couldn’t save volume $handle: " . implode(', ', $volume->getFirstErrors()));
        }
        $this->stdout("  + volume $handle\n");
        return $volume;
    }

    private function tagGroup(string $handle, string $name): TagGroup
    {
        $tags = Craft::$app->getTags();
        if ($existing = $tags->getTagGroupByHandle($handle)) {
            return $existing;
        }
        $group = new TagGroup(['handle' => $handle, 'name' => $name]);
        $group->setFieldLayout(new FieldLayout(['type' => Tag::class]));
        if (!$tags->saveTagGroup($group)) {
            throw new Exception("Couldn’t save tag group $handle");
        }
        $this->stdout("  + tag group $handle\n");
        return $group;
    }

    private function globalSet(string $handle, string $name, array $tabs): GlobalSet
    {
        $globals = Craft::$app->getGlobals();
        if ($existing = $globals->getSetByHandle($handle)) {
            return $existing;
        }
        $set = new GlobalSet(['handle' => $handle, 'name' => $name]);
        $set->setFieldLayout($this->layout(GlobalSet::class, $tabs, false));
        if (!$globals->saveSet($set)) {
            throw new Exception("Couldn’t save global set $handle: " . implode(', ', $set->getFirstErrors()));
        }
        $this->stdout("  + global set $handle\n");
        return $set;
    }

    private function seedEntry(string $sectionHandle, string $slug, string $title, array $values): Entry
    {
        $existing = Entry::find()->section($sectionHandle)->slug($slug)->status(null)->one();
        if ($existing) {
            return $existing;
        }
        $section = Craft::$app->getEntries()->getSectionByHandle($sectionHandle);
        $entry = new Entry([
            'sectionId' => $section->id,
            'typeId' => $section->getEntryTypes()[0]->id,
            'title' => $title,
            'slug' => $slug,
        ]);
        $entry->setFieldValues(array_filter($values, fn($v) => $v !== null));
        if (!Craft::$app->getElements()->saveElement($entry)) {
            throw new Exception("Couldn’t save entry $slug: " . implode(', ', $entry->getFirstErrors()));
        }
        $this->stdout("  + $sectionHandle/$slug\n");
        return $entry;
    }

    private function seedSingle(string $sectionHandle, array $values): void
    {
        $entry = Entry::find()->section($sectionHandle)->status(null)->one();
        if (!$entry) {
            return;
        }
        $entry->setFieldValues($values);
        Craft::$app->getElements()->saveElement($entry);
        $this->stdout("  ~ $sectionHandle\n");
    }

    private function tag(string $groupHandle, string $title): Tag
    {
        $tag = Tag::find()->group($groupHandle)->title($title)->one();
        if ($tag) {
            return $tag;
        }
        $group = Craft::$app->getTags()->getTagGroupByHandle($groupHandle);
        $tag = new Tag(['groupId' => $group->id, 'title' => $title]);
        Craft::$app->getElements()->saveElement($tag);
        return $tag;
    }
}
