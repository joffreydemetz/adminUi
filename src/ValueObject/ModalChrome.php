<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminUi\ValueObject;

/**
 * ModalChrome represents the chrome configuration for modal dialogs: the title,
 * size, noheader and closeIcon keys a modal answer carries.
 *
 * @deprecated since 2.4.0, removed in 3.0.0: nothing builds one; the traits hand the modal title and size to their views directly
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ModalChrome
{
    public const SIZE_SM = 'sm';
    public const SIZE_MD = 'md';
    public const SIZE_LG = 'lg';
    public const SIZE_XL = 'xl';

    /**
     * @param string $size      one of the SIZE_* constants
     * @param bool   $noheader  true to show no header
     * @param bool   $closeIcon true to show the close icon
     */
    public function __construct(
        public string $title = '',
        public string $size = self::SIZE_MD,
        public bool $noheader = false,
        public bool $closeIcon = true,
    ) {}

    /**
     * Create a ModalChrome from an array of data, the keys of toArray(); a
     * missing key takes its default
     */
    public static function fromArray(array $data): static
    {
        return new static(
            $data['title'] ?? '',
            $data['size'] ?? self::SIZE_MD,
            $data['noheader'] ?? false,
            $data['closeIcon'] ?? true,
        );
    }

    /**
     * Convert to array for response data
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'size' => $this->size,
            'noheader' => $this->noheader,
            'closeIcon' => $this->closeIcon,
        ];
    }

    /**
     * A copy with this title
     */
    public function withTitle(string $title): static
    {
        $new = clone $this;
        $new->title = $title;
        return $new;
    }

    /**
     * A copy with this size
     */
    public function withSize(string $size): static
    {
        $new = clone $this;
        $new->size = $size;
        return $new;
    }

    /**
     * A copy with this noheader flag
     */
    public function withNoHeader(bool $noheader = true): static
    {
        $new = clone $this;
        $new->noheader = $noheader;
        return $new;
    }

    /**
     * A copy with this closeIcon flag
     */
    public function withCloseIcon(bool $closeIcon = true): static
    {
        $new = clone $this;
        $new->closeIcon = $closeIcon;
        return $new;
    }
}
