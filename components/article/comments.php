<?php if (!defined('ABSPATH')) exit;
/**
 * Comment list and form for the current post (loaded through comments.php / comments_template()).
 */
if (post_password_required()) return;
$count = (int) get_comments_number();
?>
<section id="comments" class="comments-area" aria-label="Komentar">
  <?php sm_component('ui/side-head', array('title' => 'Komentar', 'after' => $count ? ' <span class="comment-count">(' . $count . ')</span>' : '')); ?>

  <?php if (have_comments()) : ?>
    <ol class="comment-list">
      <?php
      wp_list_comments(array(
          'style' => 'ol',
          'avatar_size' => 40,
          'short_ping' => true,
          'reply_text' => 'Balas',
      ));
      ?>
    </ol>
    <?php the_comments_pagination(array('prev_text' => '&larr; Sebelumnya', 'next_text' => 'Berikutnya &rarr;')); ?>
  <?php elseif (comments_open()) : ?>
    <p class="no-comments">Belum ada komentar. Jadilah yang pertama berkomentar.</p>
  <?php endif; ?>

  <?php if (!comments_open() && $count) : ?>
    <p class="no-comments">Komentar untuk berita ini sudah ditutup.</p>
  <?php endif; ?>

  <?php
  $req = get_option('require_name_email');
  comment_form(array(
      'title_reply' => 'Tulis Komentar',
      'title_reply_to' => 'Balas komentar %s',
      'title_reply_before' => '<h3 id="reply-title" class="comment-reply-title">',
      'title_reply_after' => '</h3>',
      'cancel_reply_link' => 'Batal',
      'label_submit' => 'Kirim Komentar',
      'class_submit' => 'comment-submit',
      'comment_notes_before' => '<p class="comment-notes">Email Anda tidak akan dipublikasikan.' . ($req ? ' Kolom bertanda <span class="required">*</span> wajib diisi.' : '') . '</p>',
      'logged_in_as' => '',
      'comment_field' => '<p class="comment-form-comment"><label for="comment">Komentar <span class="required">*</span></label><textarea id="comment" name="comment" rows="5" maxlength="65525" required placeholder="Tulis komentar Anda dengan sopan dan relevan..."></textarea></p>',
      'fields' => array(
          'author' => '<p class="comment-form-author"><label for="author">Nama' . ($req ? ' <span class="required">*</span>' : '') . '</label><input id="author" name="author" type="text" autocomplete="name" value="' . esc_attr(wp_get_current_commenter()['comment_author']) . '" maxlength="245"' . ($req ? ' required' : '') . '></p>',
          'email' => '<p class="comment-form-email"><label for="email">Email' . ($req ? ' <span class="required">*</span>' : '') . '</label><input id="email" name="email" type="email" autocomplete="email" value="' . esc_attr(wp_get_current_commenter()['comment_author_email']) . '" maxlength="100"' . ($req ? ' required' : '') . '></p>',
          'cookies' => '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"> <label for="wp-comment-cookies-consent">Simpan nama dan email saya untuk komentar berikutnya.</label></p>',
      ),
  ));
  ?>
</section>
