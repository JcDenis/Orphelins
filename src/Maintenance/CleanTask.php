<?php

declare(strict_types=1);

namespace Dotclear\Plugin\Orphelins\Maintenance;

use Dotclear\App;
use Dotclear\Plugin\maintenance\MaintenanceTask;
use Dotclear\Plugin\Orphelins\Items;
use Dotclear\Plugin\Orphelins\My;
use Dotclear\Plugin\Orphelins\PostLinks;

/**
 * @brief       Orphelins task for the plugin maintenance: remove the links between entries and media which do not exist anymore.
 * @ingroup     Orphelins
 *
 * Databases without foreign keys keep them: the list of entries shows an attachment icon for nothing,
 * and an import of the blog into a database with foreign keys fails.
 * The links of the deleted entries belong to no blog: only a super admin removes them.
 * This class is only loaded by the plugin maintenance.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class CleanTask extends MaintenanceTask
{
    /**
     * Task ID.
     *
     * @var     string  ID
     */
    public const ID = 'OrphelinsClean';

    /**
     * Task ID (class name).
     */
    protected ?string $id = self::ID;

    /**
     * Task limited to current blog.
     */
    protected bool $blog = true;

    /**
     * Task group container.
     */
    protected string $group = 'purge';

    protected function init(): void
    {
        $this->perm    = App::auth()::PERMISSION_CONTENT_ADMIN;
        $this->name    = __('Links to deleted media');
        $this->task    = __('Remove links to deleted media');
        $this->success = __('Links to deleted media removed.');
        $this->error   = __('Failed to remove links to deleted media.');

        $this->description = __('Remove the links of the entries to media which are not in the media library anymore (and, for a super admin, the links of deleted entries). Databases without foreign keys keep them: the list of entries shows an attachment for nothing, and an import of the blog may fail.');
    }

    public function execute(): bool|int
    {
        if (!My::isAllowed()) {
            return false;
        }

        $count = PostLinks::deleteDeadMedia();
        // The lines of the report about these links are not true anymore
        Items::deleteNoMedia();
        if (App::auth()->isSuperAdmin()) {
            $count += PostLinks::deleteDeadPosts();
        }

        $this->success = $count === 0 ?
            __('There was no link to a deleted media.') :
            sprintf(__('%d link to a deleted media removed.', '%d links to deleted media removed.', $count), $count);

        return true;
    }
}
