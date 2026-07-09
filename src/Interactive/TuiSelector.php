<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands\Interactive;

use Devkit\ComposerCommands\ScriptLinesParser;
use Symfony\Component\Tui\Event\CancelEvent;
use Symfony\Component\Tui\Event\SelectEvent;
use Symfony\Component\Tui\Event\SubmitEvent;
use Symfony\Component\Tui\Style\Border;
use Symfony\Component\Tui\Style\Direction;
use Symfony\Component\Tui\Style\Padding;
use Symfony\Component\Tui\Style\Style;
use Symfony\Component\Tui\Style\StyleSheet;
use Symfony\Component\Tui\Tui;
use Symfony\Component\Tui\Widget\ContainerWidget;
use Symfony\Component\Tui\Widget\EditorWidget;
use Symfony\Component\Tui\Widget\InputWidget;
use Symfony\Component\Tui\Widget\SelectListWidget;
use Symfony\Component\Tui\Widget\TextWidget;

/**
 * Full-screen filterable list picker using symfony/tui.
 *
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 */
final class TuiSelector
{
    /**
     * @param list<array{value: string, label: string, description?: string}> $items
     */
    public function choose(string $title, string $subtitle, array $items): ?string
    {
        if ($items === []) {
            return null;
        }

        $selected = null;
        $styleSheet = $this->baseStyleSheet();

        $header = new TextWidget($title);
        $header->addStyleClass('font-bold text-cyan-400');

        $hint = new TextWidget($subtitle);
        $hint->addStyleClass('text-gray-400 mb-1');

        $help = new TextWidget('↑↓ navigate · Enter select · Esc cancel · type to filter');
        $help->addStyleClass('text-gray-500 mt-1');

        $list = new SelectListWidget(
            items: $items,
            maxVisible: min(16, max(5, count($items))),
        );

        $container = $this->panelContainer();
        $container->add($header);
        $container->add($hint);
        $container->add($list);
        $container->add($help);

        $tui = new Tui($styleSheet);
        $tui->add($container);

        $list->on(SelectEvent::class, function (SelectEvent $event) use (&$selected, $tui): void {
            $selected = $event->getValue();
            $tui->stop();
        });

        $list->on(CancelEvent::class, static function () use ($tui): void {
            $tui->stop();
        });

        $tui->run();

        return $selected;
    }

    /**
     * @param list<string> $choices
     */
    public function chooseFromLabels(string $title, string $subtitle, array $choices): ?string
    {
        $items = [];
        foreach ($choices as $choice) {
            $items[] = ['value' => $choice, 'label' => $choice];
        }

        return $this->choose($title, $subtitle, $items);
    }

    public function ask(string $title, string $label, ?string $default = null): ?string
    {
        $result = null;
        $cancelled = false;
        $styleSheet = $this->baseStyleSheet();

        $header = new TextWidget($title);
        $header->addStyleClass('font-bold text-cyan-400');

        $prompt = new TextWidget($label);
        $prompt->addStyleClass('text-gray-300 mb-1');

        $input = new InputWidget();
        $input->setPrompt('> ');
        if ($default !== null && $default !== '') {
            $input->setValue($default);
        }

        $help = new TextWidget('Enter submit · Esc cancel');
        $help->addStyleClass('text-gray-500 mt-1');

        $container = $this->panelContainer();
        $container->add($header);
        $container->add($prompt);
        $container->add($input);
        $container->add($help);

        $tui = new Tui($styleSheet);
        $tui->add($container);

        $input->on(SubmitEvent::class, function (SubmitEvent $event) use (&$result, $tui): void {
            $result = $event->getValue();
            $tui->stop();
        });

        $input->on(CancelEvent::class, static function () use (&$cancelled, $tui): void {
            $cancelled = true;
            $tui->stop();
        });

        $input->setFocused(true);

        $tui->run();

        return $cancelled ? null : $result;
    }

    /**
     * @return list<string>|null
     */
    public function askLines(string $title, string $subtitle, ?string $initial = null): ?array
    {
        $result = null;
        $cancelled = false;
        $styleSheet = $this->baseStyleSheet();

        $header = new TextWidget($title);
        $header->addStyleClass('font-bold text-cyan-400');

        $hint = new TextWidget($subtitle);
        $hint->addStyleClass('text-gray-300 mb-1');

        $editor = new EditorWidget();
        $editor->setMinVisibleLines(8);
        $editor->expandVertically(true);
        if ($initial !== null && $initial !== '') {
            $editor->setText($initial);
        }

        $help = new TextWidget('One command per line · Ctrl+Enter submit · Esc cancel');
        $help->addStyleClass('text-gray-500 mt-1');

        $container = $this->panelContainer();
        $container->add($header);
        $container->add($hint);
        $container->add($editor);
        $container->add($help);

        $tui = new Tui($styleSheet);
        $tui->add($container);

        $editor->on(SubmitEvent::class, function (SubmitEvent $event) use (&$result, $tui): void {
            $result = ScriptLinesParser::parse($event->getValue());
            $tui->stop();
        });

        $editor->on(CancelEvent::class, static function () use (&$cancelled, $tui): void {
            $cancelled = true;
            $tui->stop();
        });

        $editor->setFocused(true);

        $tui->run();

        return $cancelled ? null : $result;
    }

    public function confirm(string $title, string $question, bool $default = false): bool
    {
        $items = [
            ['value' => 'yes', 'label' => 'Yes', 'description' => $default ? 'default' : ''],
            ['value' => 'no', 'label' => 'No', 'description' => $default ? '' : 'default'],
        ];

        $choice = $this->choose($title, $question, $items);

        if ($choice === null) {
            return false;
        }

        return $choice === 'yes';
    }

    public function preview(string $title, string $body): bool
    {
        $result = null;
        $styleSheet = $this->baseStyleSheet();

        $header = new TextWidget($title);
        $header->addStyleClass('font-bold text-cyan-400');

        $preview = new TextWidget($body);
        $preview->addStyleClass('text-gray-200 mb-1');

        $help = new TextWidget('Apply this change?');
        $help->addStyleClass('text-gray-400 mb-1');

        $list = new SelectListWidget(
            items: [
                ['value' => 'yes', 'label' => 'Apply'],
                ['value' => 'no', 'label' => 'Cancel'],
            ],
            maxVisible: 2,
        );

        $hint = new TextWidget('↑↓ navigate · Enter select · Esc cancel');
        $hint->addStyleClass('text-gray-500 mt-1');

        $container = $this->panelContainer();
        $container->add($header);
        $container->add($preview);
        $container->add($help);
        $container->add($list);
        $container->add($hint);

        $tui = new Tui($styleSheet);
        $tui->add($container);

        $list->on(SelectEvent::class, function (SelectEvent $event) use (&$result, $tui): void {
            $result = $event->getValue();
            $tui->stop();
        });

        $list->on(CancelEvent::class, static function () use (&$result, $tui): void {
            $result = 'no';
            $tui->stop();
        });

        $tui->run();

        return $result === 'yes';
    }

    private function baseStyleSheet(): StyleSheet
    {
        $styleSheet = new StyleSheet();
        $styleSheet->addRule(':root', new Style(padding: Padding::all(1)));
        $styleSheet->addRule('.panel', new Style(
            padding: Padding::all(1),
            border: Border::all(1, 'rounded', 'blue'),
        ));

        return $styleSheet;
    }

    private function panelContainer(): ContainerWidget
    {
        $container = new ContainerWidget();
        $container->setStyle(new Style(direction: Direction::Vertical));
        $container->addStyleClass('panel');

        return $container;
    }
}
