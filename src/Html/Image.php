<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\Html;

/**
 * Admin-surface image renderer — the shared jdz/ui display layer, exposed
 * under the AdminUi namespace so admin code (list thumbnails, previews)
 * depends on adminUi alone.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Image extends \JDZ\Ui\Html\Image {}
