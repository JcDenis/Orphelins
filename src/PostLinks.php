<?php

declare(strict_types=1);

namespace Dotclear\Plugin\Orphelins;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Database\Statement\DeleteStatement;
use Dotclear\Database\Statement\JoinStatement;
use Dotclear\Database\Statement\SelectStatement;

/**
 * @brief       Orphelins links between entries and media.
 * @ingroup     Orphelins
 *
 * The links of the core table post_media: attachments, featured media… whatever their link type.
 *
 * The core counts on foreign keys to delete the links of a deleted media or of a deleted entry.
 * Databases without them (MySQL tables with the MyISAM engine) keep these links: the list of entries
 * shows an attachment icon for nothing, and an import of the blog into a database with foreign keys fails.
 * The core also deletes from the media library the media whose file is missing, when a folder of the media library is opened.
 *
 * All methods do NOT check permissions: callers must do it.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class PostLinks
{
    /**
     * Get the media linked to an entry, with the media which do not exist anymore.
     *
     * @return  array<int, array{media_id: int, link_type: string, exists: bool, file: string, local: bool}>    The links, file is empty and local false when the media does not exist
     */
    public static function ofPost(int $post_id): array
    {
        $prefix = App::db()->con()->prefix();
        $path   = App::blog()->settings()->get('system')->getStr('public_path', false);

        $sql = new SelectStatement();
        $rs  = $sql
            ->columns([
                'PM.media_id',
                'PM.link_type',
                $sql->as('M.media_id', 'found_id'),
                'M.media_file',
                'M.media_path',
            ])
            ->from($sql->as($prefix . App::postMedia()::POST_MEDIA_TABLE_NAME, 'PM'))
            ->join(
                (new JoinStatement())
                    ->left()
                    ->from($sql->as($prefix . App::postMedia()::MEDIA_TABLE_NAME, 'M'))
                    ->on('M.media_id = PM.media_id')
                    ->statement()
            )
            ->where('PM.post_id = ' . $post_id)
            ->order('PM.media_id ASC')
            ->select();

        $links = [];
        if ($rs instanceof MetaRecord) {
            while ($rs->fetch()) {
                $exists  = $rs->intField('found_id') > 0;
                $links[] = [
                    'media_id'  => $rs->intField('media_id'),
                    'link_type' => self::str($rs, 'link_type'),
                    'exists'    => $exists,
                    'file'      => $exists ? self::str($rs, 'media_file') : '',
                    // The file of a media of another media library can not be looked for
                    'local' => $exists && self::str($rs, 'media_path') === $path,
                ];
            }
        }

        return $links;
    }

    /**
     * Detach a media from an entry, whatever the link type.
     */
    public static function detach(int $post_id, int $media_id): void
    {
        App::postMedia()->removePostMedia($post_id, $media_id);
    }

    /**
     * Count the links of the entries of current blog to media which do not exist anymore.
     */
    public static function countDeadMedia(): int
    {
        $sql = new SelectStatement();
        $rs  = self::deadMediaWhere($sql->column($sql->count('media_id')))->select();

        return $rs instanceof MetaRecord ? $rs->cardinal() : 0;
    }

    /**
     * Count the links of entries which do not exist anymore, in all the blogs: they belong to no blog.
     */
    public static function countDeadPosts(): int
    {
        $sql = new SelectStatement();
        $rs  = self::deadPostsWhere($sql->column($sql->count('media_id')))->select();

        return $rs instanceof MetaRecord ? $rs->cardinal() : 0;
    }

    /**
     * Delete the links of the entries of current blog to media which do not exist anymore.
     *
     * @return  int     The number of links deleted
     */
    public static function deleteDeadMedia(): int
    {
        $count = self::countDeadMedia();
        if ($count > 0) {
            self::deadMediaWhere(new DeleteStatement())->delete();
            App::blog()->triggerBlog();
        }

        return $count;
    }

    /**
     * Delete the links of entries which do not exist anymore, in all the blogs.
     *
     * @return  int     The number of links deleted
     */
    public static function deleteDeadPosts(): int
    {
        $count = self::countDeadPosts();
        if ($count > 0) {
            self::deadPostsWhere(new DeleteStatement())->delete();
        }

        return $count;
    }

    /**
     * @template T of SelectStatement|DeleteStatement
     *
     * @param   T   $sql
     *
     * @return  T
     */
    private static function deadMediaWhere(SelectStatement|DeleteStatement $sql): SelectStatement|DeleteStatement
    {
        $prefix = App::db()->con()->prefix();

        $media = new SelectStatement();
        $media
            ->column('media_id')
            ->from($prefix . App::postMedia()::MEDIA_TABLE_NAME);

        $posts = new SelectStatement();
        $posts
            ->column('post_id')
            ->from($prefix . App::blog()::POST_TABLE_NAME)
            ->where('blog_id = ' . $posts->quote(App::blog()->id()));

        $sql
            ->from($prefix . App::postMedia()::POST_MEDIA_TABLE_NAME)
            ->where('media_id NOT IN (' . $media->statement() . ')')
            ->and('post_id IN (' . $posts->statement() . ')');

        return $sql;
    }

    /**
     * @template T of SelectStatement|DeleteStatement
     *
     * @param   T   $sql
     *
     * @return  T
     */
    private static function deadPostsWhere(SelectStatement|DeleteStatement $sql): SelectStatement|DeleteStatement
    {
        $prefix = App::db()->con()->prefix();

        $posts = new SelectStatement();
        $posts
            ->column('post_id')
            ->from($prefix . App::blog()::POST_TABLE_NAME);

        $sql
            ->from($prefix . App::postMedia()::POST_MEDIA_TABLE_NAME)
            ->where('post_id NOT IN (' . $posts->statement() . ')');

        return $sql;
    }

    /**
     * Get a field as a string, even if the database gives a number.
     */
    private static function str(MetaRecord $rs, string $field): string
    {
        $value = $rs->field($field);

        return is_scalar($value) ? (string) $value : '';
    }
}
