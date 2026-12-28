<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminUi\Form;

use JDZ\Form\Contract\FormInterface;
use JDZ\Renderer\Element;
use JDZ\Renderer\ElementsTrait;

/**
 * FormView wraps a JDZ Form for admin page display with fieldset accordion panel states.
 * toData() gives the form's data as `form` and one panel per fieldset as
 * `panels`; AdminControllerTrait hands it to the item view as `adminFormView`.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FormView extends Element
{
    use ElementsTrait;

    protected string $renderer = 'form.view';

    private ?FormInterface $form = null;
    private array $panelStates = [];

    /**
     * The name is not part of the data: the HTML form's name is the wrapped
     * form's own.
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * Set the form to wrap
     */
    public function setForm(FormInterface $form): static
    {
        $this->form = $form;
        return $this;
    }

    /**
     * Get the wrapped form
     *
     * @throws \LogicException when setForm() was never called
     */
    public function getForm(): FormInterface
    {
        return $this->requireForm('getForm');
    }

    /**
     * The template name, `form.view`.
     */
    public function getRenderer(): string
    {
        return $this->renderer;
    }

    /**
     * Compute and set panel states for all fieldsets: an unlabelled fieldset is
     * 'force' (always open), the first labelled one 'active' (open), the other
     * labelled ones 'closed'. Replaces every state set before.
     *
     * @throws \LogicException when setForm() was never called
     */
    public function computePanelStates(): static
    {
        return $this->computePanelStatesFrom($this->requireForm('computePanelStates')->toData());
    }

    /**
     * The panel states of an already serialised form.
     */
    private function computePanelStatesFrom(array $formData): static
    {
        $fieldsets = $formData['fieldsets'] ?? [];

        $firstLabeledIndex = null;
        $hasLabeled = false;

        foreach ($fieldsets as $index => $fieldset) {
            if (!empty($fieldset['label'])) {
                $hasLabeled = true;
                if ($firstLabeledIndex === null) {
                    $firstLabeledIndex = $index;
                }
            }
        }

        $this->panelStates = [];
        foreach ($fieldsets as $index => $fieldset) {
            if (empty($fieldset['label'])) {
                // Unlabeled fieldsets are always "force" (open)
                $this->panelStates[$fieldset['name']] = 'force';
            } elseif ($index === $firstLabeledIndex) {
                // First labeled fieldset is "active" (open)
                $this->panelStates[$fieldset['name']] = 'active';
            } else {
                // Other labeled fieldsets are "closed" (collapsed)
                $this->panelStates[$fieldset['name']] = 'closed';
            }
        }

        return $this;
    }

    /**
     * Set panel state for a specific fieldset ('force', 'active' or 'closed').
     * Once any state is set, toData() computes none: a fieldset left without
     * one is 'closed'.
     */
    public function setPanelState(string $fieldsetName, string $state): static
    {
        $this->panelStates[$fieldsetName] = $state;
        return $this;
    }

    /**
     * Get panel state for a specific fieldset, null when it has none
     */
    public function getPanelState(string $fieldsetName): ?string
    {
        return $this->panelStates[$fieldsetName] ?? null;
    }

    /**
     * Get all panel states
     *
     * @return array<string,string> fieldset name => state
     */
    public function getPanelStates(): array
    {
        return $this->panelStates;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `form`, the wrapped form's data, and `panels`: name, label,
     * description and state of each fieldset. The states are computed on the
     * first call when none is set, and kept.
     *
     * @throws \LogicException when setForm() was never called
     */
    public function toData(): array
    {
        $data = parent::toData();

        // the form is serialised once: the panels read the same data
        $data['form'] = $this->requireForm('toData')->toData();
        $data['panels'] = $this->computePanelStatesForData($data['form']);

        return $data;
    }

    /**
     * Compute panel states for the toData output: the states are computed first
     * when none is set.
     */
    private function computePanelStatesForData(array $formData): array
    {
        if (empty($this->panelStates)) {
            $this->computePanelStatesFrom($formData);
        }

        $fieldsets = $formData['fieldsets'] ?? [];
        $panels = [];

        foreach ($fieldsets as $fieldset) {
            $panels[] = [
                'name' => $fieldset['name'],
                'label' => $fieldset['label'] ?? '',
                'description' => $fieldset['description'] ?? '',
                'state' => $this->panelStates[$fieldset['name']] ?? 'closed',
            ];
        }

        return $panels;
    }

    /**
     * @throws \LogicException when setForm() was never called
     */
    private function requireForm(string $caller): FormInterface
    {
        if (null === $this->form) {
            throw new \LogicException('FormView::setForm() must be called before ' . $caller . '()');
        }

        return $this->form;
    }
}
