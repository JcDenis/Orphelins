<?php

declare(strict_types=1);

namespace Dotclear\Plugin\Orphelins;

use Dotclear\App;

/**
 * @brief       Orphelins item descriptor.
 * @ingroup     Orphelins
 *
 * An item is something checked: a link or a file used by an entry, or a media no entry uses.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class Item
{
    /**
     * @param   int     $id             The item ID
     * @param   int     $type           The item type, see Items::TYPE_xxx
     * @param   string  $url            The address as written in the entry, or the path of the media in the media library ("#" and its ID for a media linked to an entry which does not exist anymore)
     * @param   int     $status         The item status, see Items::STATUS_xxx
     * @param   int     $code           The HTTP code of the last check, 0 if none
     * @param   string  $info           The result of the last check, see Items::INFO_xxx
     * @param   string  $checked        The date of the last check (server time), empty if never checked
     * @param   int     $post_id        The entry ID, 0 for an unused media
     * @param   string  $post_title     The entry title
     * @param   string  $post_type      The entry type
     * @param   int     $media_id       The media ID of an unused media or of a media linked to an entry, 0 otherwise or if the media does not exist anymore
     */
    public function __construct(
        public readonly int $id,
        public readonly int $type,
        public readonly string $url,
        public readonly int $status,
        public readonly int $code,
        public readonly string $info,
        public readonly string $checked,
        public readonly int $post_id,
        public readonly string $post_title,
        public readonly string $post_type,
        public readonly int $media_id,
    ) {
    }

    /**
     * Get the result of the last check as a key: what the lists show, filter and export.
     *
     * @return  string  "waiting", "http-" followed by the HTTP code, "redirect-dead", or one of Items::INFO_xxx
     */
    public function result(): string
    {
        if ($this->status === Items::STATUS_PENDING) {
            return Items::RESULT_WAITING;
        }

        // An unused media is shown as it is now, like its size: its file may be missing from the disk
        if ($this->type === Items::TYPE_ORPHAN) {
            return $this->fileExists() ? Items::INFO_UNUSED : Items::INFO_MISSING;
        }

        $info = explode(' ', $this->info, 2)[0];

        return match ($info) {
            Items::INFO_HTTP     => Items::RESULT_HTTP . $this->code,
            Items::INFO_REDIRECT => $this->status === Items::STATUS_OK ? Items::INFO_REDIRECT : Items::RESULT_REDIRECT_DEAD,
            default              => $info,
        };
    }

    /**
     * Check if the file of an unused media, or of a media linked to an entry, is on the disk of the media library.
     */
    public function fileExists(): bool
    {
        return ($this->type === Items::TYPE_ORPHAN || ($this->type === Items::TYPE_ATTACHED && $this->media_id > 0))
            && is_file(App::media()->getRoot() . '/' . $this->url);
    }

    /**
     * Get the ID of the media linked to an entry, even if the media does not exist anymore.
     *
     * @return  int     The media ID, 0 if this is not a media linked to an entry
     */
    public function attachedId(): int
    {
        if ($this->type !== Items::TYPE_ATTACHED) {
            return 0;
        }

        return $this->media_id > 0 ? $this->media_id : (int) ltrim($this->url, '#');
    }

    /**
     * Get the link type of a media linked to an entry (attachment, featured…), from the result of its check.
     */
    public function linkType(): string
    {
        return $this->type === Items::TYPE_ATTACHED ? (explode(' ', $this->info, 2)[1] ?? '') : '';
    }

    /**
     * Something is wrong or may be wrong with this item.
     */
    public function isProblem(): bool
    {
        return in_array($this->status, Items::PROBLEMS, true);
    }
}
