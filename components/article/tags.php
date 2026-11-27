<?php if (!defined('ABSPATH')) exit;
/**
 * Tag list under the article.
 */
if (!sm_opt('single_tags_show')) return;
?>
<?php the_tags('<div class="tag-cloud">', '', '</div>'); ?>
