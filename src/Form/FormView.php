<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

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
        $this->panelStates = $this->defaultPanelStates($this->requireForm('computePanelStates')->toData()['fieldsets'] ?? []);

        return $this;
    }

    /**
     * @param iterable<array<string,mixed>> $fieldsets the fieldsets of a serialised form
     *
     * @return array<string,string> fieldset name => state
     */
    private function defaultPanelStates(iterable $fieldsets): array
    {
        $states = [];
        $labelled = 'active';

        foreach ($fieldsets as $fieldset) {
            if (empty($fieldset['label'])) {
                $states[$fieldset['name']] = 'force';
            } else {
                $states[$fieldset['name']] = $labelled;
                $labelled = 'closed';
            }
        }

        return $states;
    }

    /**
     * Set panel state for a specific fieldset ('force', 'active' or 'closed').
     * toData() computes the state of the others, as computePanelStates() does.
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
     * description and state of each fieldset. A state that is not set is
     * computed, and kept.
     *
     * @throws \LogicException when setForm() was never called
     */
    public function toData(): array
    {
        $data = parent::toData();

        // the form is serialised once: the panels read the same data
        $data['form'] = $this->requireForm('toData')->toData();
        $fieldsets = $data['form']['fieldsets'] ?? [];
        $this->panelStates += $this->defaultPanelStates($fieldsets);

        $data['panels'] = [];
        foreach ($fieldsets as $fieldset) {
            $data['panels'][] = [
                'name' => $fieldset['name'],
                'label' => $fieldset['label'] ?? '',
                'description' => $fieldset['description'] ?? '',
                'state' => $this->panelStates[$fieldset['name']],
            ];
        }

        return $data;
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
