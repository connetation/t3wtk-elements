<?php

declare(strict_types=1);

/*
 * This file is part of the Connetation TYPO3 Web Toolkit - T3WTK.
 *
 * Copyright (c) Connetation Web Engineering GmbH
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Connetation\T3wtkElements\DataProcessing;

use Connetation\T3wtkBase\Service\ButtonStyleItemsProcFunc;
use Connetation\T3wtkBase\Utility\RadiusOptions;
use TYPO3\CMS\Core\Service\FlexFormService;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Validated settings for the CTA Banner (conn_cta_banner):
 *
 *   settings.layout        centered | split | image
 *   settings.imagePosition right | left
 *   settings.box           accent | subtle | custom | none
 *   settings.boxStyle      CSS custom properties for the "custom" box
 *                          (background/text colour, #rrggbb or #rrggbbaa with opacity)
 *   settings.borderRadius  RadiusOptions value (theme, none, small, medium, large, pill)
 *   buttons                list of {label, link, class} — only slots with label and link;
 *                          an empty or invalid style falls back per slot
 *                          (1 primary, 2 outline, 3 link)
 */
final class CtaBannerSettingsProcessor implements DataProcessorInterface
{
    private const SETTINGS_FIELD = 'tx_conn_t3wtk_elements_cta_banner_settings';
    private const LAYOUTS = ['centered', 'split', 'image'];
    private const IMAGE_POSITIONS = ['right', 'left'];
    private const BOXES = ['accent', 'subtle', 'custom', 'none'];
    private const BUTTON_FALLBACKS = [1 => 'btn btn-primary', 2 => 'btn btn-outline-primary', 3 => 'btn btn-link'];

    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $flexData = GeneralUtility::makeInstance(FlexFormService::class)
            ->convertFlexFormContentToArray((string)($processedData['data'][self::SETTINGS_FIELD] ?? ''));
        $raw = $flexData['settings'] ?? [];

        $box = $this->pick($raw['box'] ?? null, self::BOXES, 'accent');
        $boxStyle = '';
        if ($box === 'custom') {
            $background = $this->resolveHexColor((string)($raw['boxBackgroundColor'] ?? ''));
            $text = $this->resolveHexColor((string)($raw['boxTextColor'] ?? ''));
            $boxStyle = ($background !== null ? '--conn-cta-bg: ' . $background . ';' : '')
                . ($text !== null ? ' --conn-cta-fg: ' . $text . ';' : '');
        }

        $buttons = [];
        foreach (self::BUTTON_FALLBACKS as $slot => $fallback) {
            $label = trim((string)($raw['button' . $slot . 'Label'] ?? ''));
            $link = trim((string)($raw['button' . $slot . 'Link'] ?? ''));
            if ($label === '' || $link === '') {
                continue;
            }
            $style = trim((string)($raw['button' . $slot . 'Style'] ?? ''));
            $buttons[] = [
                'label' => $label,
                'link'  => $link,
                'class' => ButtonStyleItemsProcFunc::isButtonClass($style) ? $style : $fallback,
            ];
        }

        $settings = [
            'layout'        => $this->pick($raw['layout'] ?? null, self::LAYOUTS, 'centered'),
            'imagePosition' => $this->pick($raw['imagePosition'] ?? null, self::IMAGE_POSITIONS, 'right'),
            'box'           => $box,
            'boxStyle'      => trim($boxStyle),
            'borderRadius'  => RadiusOptions::resolve($raw['borderRadius'] ?? null),
        ];

        $typoScriptSettings = GeneralUtility::makeInstance(TypoScriptService::class)
            ->convertTypoScriptArrayToPlainArray($contentObjectConfiguration['settings.'] ?? []);

        $processedData['settings'] = array_replace_recursive($typoScriptSettings, $settings);
        $processedData['buttons'] = $buttons;

        return $processedData;
    }

    /**
     * @param list<string> $allowed
     */
    private function pick(mixed $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    /** #rrggbb or #rrggbbaa (colour picker with opacity); anything else is dropped. */
    private function resolveHexColor(string $value): ?string
    {
        $value = trim($value);

        return preg_match('/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/', $value) === 1 ? $value : null;
    }
}
