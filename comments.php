<?php
/**
 * Material Typecho Theme
 * 评论模板文件，重写了评论列表实现
 * comments.php
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!--重写评论列表-->
<?php function threadedComments($comments, $options) {
    $commentClass = '';
    $Identity = '';
    if ($comments->authorId) {
        if ($comments->authorId == $comments->ownerId) {
            $commentClass .= ' comment-by-author';
            $Identity = '<span class="label commit-author">博主</span>';
        } else {
            $commentClass .= ' comment-by-user';
        }
    } else {
        $Identity = '';
    }

    ?>

    <li id="<?php $comments->theId(); ?>" class="comment-body<?php
    if ($comments->levels > 0) {
        echo ' comment-child';
        $comments->levelsAlt(' comment-level-odd', ' comment-level-even');
    } else {
        echo ' comment-parent';
    }
    $comments->alt(' comment-odd', ' comment-even');
    echo $commentClass;
    ?>">
        <div class="comment-author">
            <?php
            // 评论如果是 QQ 邮箱且已开启 QQ 头像代理，则通过内置同源代理显示 QQ 头像
            $avatarUrl = materialQqAvatarUrl($comments->mail);
            if ($avatarUrl !== '') {
                $author = materialEsc($comments->author);
                $safeAvatarUrl = materialEsc($avatarUrl);

                echo '<img class="avatar" loading="lazy" decoding="async" src="' . $safeAvatarUrl
                    . '" alt="' . $author . '" width="40" height="40">';
            } else {
                $comments->gravatar('40', '');
            }
            ?>
            <cite class="fn"><?php $comments->author(); ?><?php echo $Identity; ?></cite>
        </div>
        <div class="comment-meta">
            <a href="<?php $comments->permalink(); ?>"><?php $comments->date('Y-m-d H:i'); ?></a>
        </div>
        <div class="comment-content">
            <?php $comments->content(); ?>
        </div>
        <div class="comment-reply">
            <?php $comments->reply('<button type="button" class="btn btn-danger btn-xs reply-button material-icon-btn" aria-label="回复">' . materialIcon('reply') . '</button>'); ?>
        </div>
        <?php if ($comments->children) { ?>
            <div class="comment-children">
                <?php $comments->threadedComments($options); ?>
            </div>
        <?php } ?>
    </li>
<?php } ?>

<div class="row">
    <div id="comments">
        <?php if(!$this->allow('comment')): ?>
            <div class="alert alert-warning">
                <span>评论已关闭</span>
            </div>
        <?php endif; ?>
        <?php $this->comments()->to($comments); ?>

<div class="alert alert-info">
    <span id="commentCount"><?php $this->commentsNum(_t('还不快抢沙发'), _t('只有地板了'), _t('已有 %d 条评论')); ?></span>
</div>

<?php $comments->listComments(); ?>

<?php materialPageNav($comments); ?>
<!-- 评论回复框 -->
<?php if($this->allow('comment')): ?>
<div id="<?php $this->respondId(); ?>" class="respond">
<div class="respond panel panel-default">
	<div class="panel-body">
	<div class="cancel-comment-reply"><?php $comments->cancelReply('<button type="button" class="btn btn-primary btn-xs btn-fab pull-right material-icon-btn" aria-label="取消回复">' . materialIcon('close') . '<span class="ripple-wrapper"></span></button>'); ?>
		</div>
		<h3 id="response">添加新评论</h3>
		<!-- 输入表单开始 -->
		    <form method="post" action="<?php $this->commentUrl() ?>" id="comment_form" class="form-horizontal">
                <input type="hidden" name="comment_error_protocol" value="prg-v1" />
                <input type="hidden" name="comment_error_anchor" value="comment_form" />
                <?php
                    $commentError = \Typecho\Cookie::get('__typecho_comment_error', '');
                    if ('' !== $commentError) {
                        \Typecho\Cookie::delete('__typecho_comment_error');
                    }
                ?>
                <?php if ('' !== $commentError): ?>
                    <div class="alert alert-danger comment-error" role="alert"><?php echo materialEsc($commentError); ?></div>
                <?php endif; ?>
		        <!-- 如果当前用户已经登录 -->
		        <?php if($this->user->hasLogin()): ?>

		            <div class="comment-user-status" role="status">
		                <?php echo materialIcon('user-circle-o', 'comment-user-status__icon'); ?>
		                <span>已登录为管理员</span>
		                <a class="comment-user-status__name" href="<?php $this->options->adminUrl(); ?>"><?php $this->user->screenName(); ?></a>
		                <a class="comment-user-status__logout" href="<?php $this->options->logoutUrl(); ?>" title="退出登录">退出登录 <span aria-hidden="true">&raquo;</span></a>
		            </div>

		        <!-- 若当前用户未登录 -->
		        <?php else: ?>

		    	<div class="form-group">
		    		<label for="comment-reply-author" class="col-sm-1 control-label required">昵称</label>
		    		<div class="col-sm-11">
		    			<div class="form-control-wrapper">
		    				<input type="text" id="comment-reply-author" name="author" class="form-control text empty" required="required" autocomplete="name" size="35" value="" placeholder="必填*"/>
		    				<span class="material-input"></span>
		    			</div>
		    		</div>
		    	</div>
				<div class="form-group">
		    		<label for="comment-reply-mail" class="col-sm-1 control-label required">邮箱</label>
		    		<div class="col-sm-11">
		    			<div class="form-control-wrapper">
		    				<input type="email" id="comment-reply-mail" name="mail" class="form-control text empty" required="required" autocomplete="email" size="35" value="" placeholder="必填*"/>
							<span class="material-input"></span>
		    			</div>
		    		</div>
		    	</div>
		    	<div class="form-group">
		    		<label for="comment-reply-url" class="col-sm-1 control-label">网站</label>
		    		<div class="col-sm-11">
		    			<div class="form-control-wrapper">
		    				<input type="url" id="comment-reply-url" name="url" class="form-control text empty" autocomplete="url" size="35" value="" placeholder="https://"/>
		    				<span class="material-input"></span>
		    			</div>
		    		</div>
		    	</div>
                <script>
                    (function () {
                        function getCookie(name) {
                            var pattern = new RegExp('(?:^|;\\s*)' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)');
                            var match = document.cookie.match(pattern);
                            if (!match) {
                                return '';
                            }
                            try {
                                return decodeURIComponent(match[1].replace(/\+/g, ' '));
                            } catch (error) {
                                return match[1];
                            }
                        }

                        var cookiePrefix = '<?php echo md5($this->request->getUrlPrefix()); ?>';
                        var fields = [
                            ['comment-reply-author', '__typecho_remember_author'],
                            ['comment-reply-mail', '__typecho_remember_mail'],
                            ['comment-reply-url', '__typecho_remember_url']
                        ];

                        for (var i = 0; i < fields.length; i++) {
                            var input = document.getElementById(fields[i][0]);
                            if (input) {
                                input.value = getCookie(cookiePrefix + fields[i][1]);
                            }
                        }
                    }());
                </script>
		        <?php endif; ?>
		        <?php
                    $rememberedCommentText = \Typecho\Cookie::get('__typecho_remember_text', '');
                    \Typecho\Cookie::delete('__typecho_remember_text');
		        ?>
		        <div class="form-group">
		    		<label for="textarea" class="col-sm-1 control-label required">内容</label>
		    		<div class="col-sm-11">
		    			<div class="form-control-wrapper">
                <textarea rows="9" cols="50" name="text" id="textarea" class="form-control textarea  empty" required="required" placeholder="允许使用的 HTML 标签 <a> <img> <blockquote> <pre>"><?php echo materialEsc($rememberedCommentText); ?></textarea>
		    				<span class="material-input"></span>
		    			</div>
		    		</div>
		    	</div>
                <?php if (\Typecho\Plugin::exists('Smilies') && class_exists('Smilies_Plugin')): ?>
                    <?php Smilies_Plugin::output(); ?>
                <?php endif; ?>
		    	<div class="form-group">
		    		<div class="col-sm-offset-1 col-sm-5">
                        <div id="captcha">
                        </div>
                        <?php if (\Typecho\Plugin::exists('Geetest') && class_exists('Geetest_Plugin')): ?>
                            <?php Geetest_Plugin::commentCaptchaRender(); ?>
                        <?php endif; ?>
		    			<button id="sub_btn" type="submit" class="btn btn-success btn-raised submit">提交评论</button>
		    		</div>
		    	</div>
		    </form>
	</div>
</div>
</div>
<?php endif; ?>
</div>
</div>
