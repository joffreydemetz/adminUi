<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminUi\Form;

use JDZ\AdminUi\Toolbar\AdminToolbar;
use JDZ\AdminUi\Toolbar\ToolbarButton;

/**
 * FormActions provides preset toolbar buttons for standard form actions:
 * save, apply, a divider and cancel / close, added to the AdminToolbar given.
 * The tips are translation keys the caller translates.
 *
 * Its hrefs are hardcoded under `/admin`, whatever the site's prefix.
 *
 * @deprecated since 2.4.0, removed in 3.0.0: AdminControllerTrait builds the item toolbar itself (buildItemToolbar())
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FormActions
{
    private AdminToolbar $toolbar;

    /**
     * The toolbar every create*() adds its buttons to.
     */
    public function __construct(AdminToolbar $toolbar)
    {
        $this->toolbar = $toolbar;
    }

    /**
     * Create standard form actions: save, apply, divider, cancel/close.
     * With $isUpdate the cancel button stays `cancel`; without, its type and
     * data-task become `close`.
     *
     * @return array<string,\JDZ\AdminUi\Toolbar\ToolbarButton> keyed save, apply, divider, cancel
     */
    public function createStandardActions(string $component, bool $isUpdate = false): array
    {
        $buttons = [];

        // Save button
        $saveButton = $this->toolbar->getToolbarButton('save', null, 'ok-circle');
        $saveButton->setTip('SAVE_AND_CLOSE'); // a translation key: the caller translates it
        $saveButton->setHref("/admin/{$component}/save"); // hardcoded under /admin
        $saveButton->addStyle('btn-lg');
        $buttons['save'] = $saveButton;

        // Apply button
        $applyButton = $this->toolbar->getToolbarButton('apply', null, 'disk-saved');
        $applyButton->setTip('SAVE'); // a translation key: the caller translates it
        $applyButton->setHref("/admin/{$component}/apply"); // hardcoded under /admin
        $applyButton->addStyle('btn-lg');
        $buttons['apply'] = $applyButton;

        // Divider
        $divider = $this->toolbar->getToolbarButton('beforeCancel', 'divider');
        $buttons['divider'] = $divider;

        // Cancel/Close button
        $cancelButton = $this->toolbar->getToolbarButton('cancel', null, 'remove-circle');
        $cancelButton->setHref("/admin/{$component}/cancel"); // hardcoded under /admin
        $cancelButton->addStyle('btn-lg');

        if ($isUpdate) {
            $cancelButton->setTip('CANCEL'); // a translation key: the caller translates it
        } else {
            $cancelButton->setType('close')
                ->setTip('CLOSE') // a translation key: the caller translates it
                ->addDataAttr('task', 'close');
        }
        $buttons['cancel'] = $cancelButton;

        return $buttons;
    }

    /**
     * Create the save button
     *
     * @param string $icon an icon name painted through IconPrefix
     */
    public function createSaveAction(string $component, string $tip = 'SAVE_AND_CLOSE', string $icon = 'ok-circle'): ToolbarButton
    {
        $button = $this->toolbar->getToolbarButton('save', null, $icon);
        $button->setTip($tip);
        $button->setHref("/admin/{$component}/save");
        $button->addStyle('btn-lg');

        return $button;
    }

    /**
     * Create a save and apply action set
     *
     * @return array<string,\JDZ\AdminUi\Toolbar\ToolbarButton> keyed save, apply
     */
    public function createSaveAndApplyActions(string $component): array
    {
        return [
            'save' => $this->createSaveAction($component),
            'apply' => $this->createApplyAction($component),
        ];
    }

    /**
     * Create an apply-only action
     *
     * @param string $icon an icon name painted through IconPrefix
     */
    public function createApplyAction(string $component, string $tip = 'SAVE', string $icon = 'disk-saved'): ToolbarButton
    {
        $button = $this->toolbar->getToolbarButton('apply', null, $icon);
        $button->setTip($tip);
        $button->setHref("/admin/{$component}/apply");
        $button->addStyle('btn-lg');

        return $button;
    }

    /**
     * Create a cancel action: with $isUpdate it stays `cancel`, tipped
     * $cancelTip; without, its type and data-task become `close`, tipped $closeTip.
     */
    public function createCancelAction(string $component, bool $isUpdate = false, string $cancelTip = 'CANCEL', string $closeTip = 'CLOSE'): ToolbarButton
    {
        $button = $this->toolbar->getToolbarButton('cancel', null, 'remove-circle');
        $button->setHref("/admin/{$component}/cancel");
        $button->addStyle('btn-lg');

        if ($isUpdate) {
            $button->setTip($cancelTip);
        } else {
            $button->setType('close')
                ->setTip($closeTip)
                ->addDataAttr('task', 'close');
        }

        return $button;
    }

    /**
     * Create a divider button
     */
    public function createDivider(string $name = 'divider'): ToolbarButton
    {
        return $this->toolbar->getToolbarButton($name, 'divider');
    }

    /**
     * Get the toolbar
     */
    public function getToolbar(): AdminToolbar
    {
        return $this->toolbar;
    }
}
