<?php
if ( post_password_required() || ( ! comments_open() && ! get_comments_number() ) ) {
	return;
}
$privacy = get_page_by_path( 'privacy' );
$quanti  = (int) get_comments_number();
?>
<div class="commenti" id="comments">
  <?php if ( have_comments() ) : ?>
    <?php if ( $quanti ) : ?>
      <h2><?php echo esc_html( 1 === $quanti ? '1 commento' : $quanti . ' commenti' ); ?></h2>
    <?php endif; ?>
    <ol class="lista-commenti"><?php wp_list_comments( array( 'style' => 'ol', 'avatar_size' => 0, 'format' => 'html5' ) ); ?></ol>
    <?php the_comments_pagination(); ?>
  <?php endif; ?>
  <?php
  comment_form( array(
    'title_reply'          => 'Lascia un commento',
    'title_reply_to'       => 'Rispondi a %s',
    'cancel_reply_link'    => 'Annulla risposta',
    'label_submit'         => 'Invia',
    'class_submit'         => 'btn btn-primary',
    'comment_notes_before' => '<p class="comment-notes">La tua email non sarà pubblicata. Leggo i commenti prima di pubblicarli.' . ( $privacy ? ' Qui trovi l\'<a href="' . esc_url( get_permalink( $privacy ) ) . '">informativa privacy</a>.' : '' ) . '</p>',
    'comment_field'        => '<p class="comment-form-comment"><label for="comment">Commento</label><textarea id="comment" name="comment" rows="6" maxlength="65525" required></textarea></p>',
  ) );
  ?>
</div>
