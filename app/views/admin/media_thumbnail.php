<?php import('app/views/admin/header.php') ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 mb-2 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-2">
            <h2 class="h3">
                <svg class="bi flex-shrink-0 me-1 mb-1" width="24" height="24"><use xlink:href="#symbol-pencil-square"/></svg>
                コンテンツ
            </h2>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/">ホーム</a></li>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/media">メディア管理</a></li>
                    <li class="breadcrumb-item active"><?php h($_view['title']) ?></li>
                </ol>
            </nav>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header heading"><?php h($_view['title']) ?></div>
            <div class="card-body">
                <p>FTPなどで画像を直接追加・変更・削除したときに、サムネイルを今の画像に合わせます。元の画像は変更しません。</p>
                <p>対象は<?php if ($_view['directory'] === '') : ?>すべてのディレクトリ<?php else : ?> <code><?php h($_view['directory']) ?></code> とその中のディレクトリ<?php endif ?>です。</p>
                <ul>
                    <li><strong>更新する</strong>: 無いサムネイルと、元の画像より古いサムネイルを作成し、元の画像が無くなったサムネイルを削除します。</li>
                    <li><strong>すべて作り直す</strong>: 今あるサムネイルも作り直します。画像を上書きしたのに変わらないときや、サムネイルの大きさの設定を変えたときに使います。</li>
                </ul>
                <p>
                    <a href="<?php t(MAIN_FILE) ?>/admin/media?directory=<?php t($_view['directory']) ?>" class="btn btn-secondary px-4">戻る</a>
                    <button type="button" class="btn btn-primary px-4 thumbnail-start" data-all="">更新する</button>
                    <button type="button" class="btn btn-warning px-4 thumbnail-start" data-all="1">すべて作り直す</button>
                </p>
                <div class="progress mb-3 d-none" id="thumbnail_progress">
                    <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <p class="d-none" id="thumbnail_status"></p>
                <div class="alert alert-warning d-none" id="thumbnail_failures"></div>
            </div>
        </div>
        <?php e($_view['widget_sets']['admin_page']) ?>
    </main>

<?php
$_view['script'] = ($_view['script'] ?? '') . '<script>
            $(document).ready(function() {
                var token     = ' . json_encode($_view['token'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';
                var url       = ' . json_encode(MAIN_FILE . '/admin/media_thumbnail', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';
                var directory = ' . json_encode($_view['directory'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';

                // 失敗したら、理由を出して止める
                var fail = function(messages) {
                    $("#thumbnail_status").text("処理できませんでした。" + messages.join(" "));
                    $(".thumbnail-start").prop("disabled", false);
                };

                var request = function(data, callback) {
                    data._token    = token;
                    data._type     = "json";
                    data.directory = directory;

                    $.post(url, data, function(response) {
                        if (response.status === "OK") {
                            token = response.values.token;
                            callback(response.values);
                        } else {
                            fail(response.messages ? response.messages : [response.message]);
                        }
                    }, "json").fail(function() {
                        fail(["通信に失敗しました。"]);
                    });
                };

                var progress = function(done, total) {
                    var percent = Math.floor(done / total * 100);

                    $("#thumbnail_progress .progress-bar").css("width", percent + "%").attr("aria-valuenow", percent);
                    $("#thumbnail_status").text(done + " / " + total + " 件を処理しました。");
                };

                var step = function(offset) {
                    request({exec: "step", offset: offset}, function(values) {
                        progress(values.done, values.total);

                        if (values.done < values.total) {
                            step(values.done);
                            return;
                        }

                        $("#thumbnail_status").text("サムネイルを更新しました。（作成: " + values.created + "件、削除: " + values.removed + "件）");
                        if (values.failures.length) {
                            $("#thumbnail_failures").removeClass("d-none").html("サムネイルを作成できなかった画像があります。大きすぎるか、壊れている可能性があります。<br>").append($("<ul class=\"mb-0\">").append($.map(values.failures, function(path) {
                                return $("<li>").text(path);
                            })));
                        }
                        $(".thumbnail-start").prop("disabled", false);
                    });
                };

                $(".thumbnail-start").on("click", function() {
                    $(".thumbnail-start").prop("disabled", true);
                    $("#thumbnail_progress, #thumbnail_failures").addClass("d-none");
                    $("#thumbnail_status").removeClass("d-none").text("画像を調べています。");

                    request({exec: "start", all: $(this).attr("data-all")}, function(values) {
                        if (values.total === 0) {
                            $("#thumbnail_status").text("更新が必要なサムネイルはありません。");
                            $(".thumbnail-start").prop("disabled", false);
                            return;
                        }

                        $("#thumbnail_progress").removeClass("d-none");
                        progress(0, values.total);
                        step(0);
                    });
                });
            });
        </script>' . "\n";
?>

<?php import('app/views/admin/footer.php') ?>
