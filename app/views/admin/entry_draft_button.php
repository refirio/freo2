                                <?php if (!empty($_view['entry']['id'])) : ?>
                                <?php if (!empty($_view['draft']['loaded'])) : ?>
                                <input type="hidden" name="draft" value="1">
                                <?php endif ?>
                                <button type="button" class="btn btn-secondary px-4 draft-save">下書</button>
                                <div class="form-text">「下書」は、公開中の内容を変えずに下書きに保存します。公開範囲・公開期間・パスワード・属性・画像・ファイルは、下書きに保存されません。</div>
                                <?php endif ?>
