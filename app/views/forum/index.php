<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="container" style="padding-top:36px;min-height:calc(100vh - 150px);">

    <!-- Wrapper centré max-width -->
    <div style="max-width: 800px; margin: 0 auto; padding-bottom: 40px;">

    <!-- En-tête -->
    <div style="margin-bottom:28px;">
        <h1 style="font-size:1.9rem;font-weight:800;color:var(--dark);margin:0 0 6px;">💬 Forum Étudiant</h1>
        <p style="color:var(--muted);margin:0;">Échangez, posez vos questions et partagez vos expériences avec la communauté CROUS.</p>
    </div>

    <!-- Tri + Compteur -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
        <span style="color:var(--muted);font-size:13px;"><?= $total ?> commentaire(s) au total · Page <?= $page ?>/<?= max(1,$pages) ?></span>
        <div style="display:flex;gap:8px;align-items:center;">
            <span style="font-size:13px;color:var(--muted);font-weight:600;">Trier :</span>
            <a href="index.php?page=forum&sort=desc&p=1"
               style="padding:6px 14px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;
                      <?= $sort==='desc' ? 'background:var(--primary);color:#fff;' : 'background:var(--card);border:2px solid var(--border);color:var(--text);' ?>">
                Plus récents
            </a>
            <a href="index.php?page=forum&sort=asc&p=1"
               style="padding:6px 14px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;
                      <?= $sort==='asc' ? 'background:var(--primary);color:#fff;' : 'background:var(--card);border:2px solid var(--border);color:var(--text);' ?>">
                Plus anciens
            </a>
        </div>
    </div>

    <!-- Formulaire nouveau commentaire -->
    <div class="forum-card" style="margin-bottom:28px;">
        <h2 style="font-size:1rem;font-weight:800;margin:0 0 14px;color:var(--dark);">✍️ Nouveau commentaire</h2>
        <form id="form-comment">
            <textarea id="comment-contenu" name="contenu" rows="4"
                      placeholder="Partagez votre message..."
                      style="width:100%;padding:14px;border:2px solid var(--border);border-radius:12px;
                             font-size:14px;font-family:inherit;resize:vertical;outline:none;
                             background:var(--surface);color:var(--text);box-sizing:border-box;
                             transition:border-color .2s;"
                      onfocus="this.style.borderColor='var(--primary)'"
                      onblur="this.style.borderColor='var(--border)'"></textarea>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;flex-wrap:wrap;gap:10px;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px;font-weight:600;color:var(--muted);">
                    <input type="checkbox" id="comment-anonyme" name="anonyme" value="1"
                           style="width:16px;height:16px;accent-color:var(--primary);cursor:pointer;">
                    Publier anonymement
                </label>
                <button type="submit" class="primary-btn" id="btn-submit-comment">
                    Publier le commentaire
                </button>
            </div>
        </form>
        <div id="comment-msg" style="display:none;margin-top:12px;padding:10px 14px;border-radius:10px;font-size:14px;font-weight:600;"></div>
    </div>

    <!-- Liste des commentaires -->
    <?php if (empty($comments)): ?>
        <div style="text-align:center;padding:60px 20px;color:var(--muted);">
            <div style="font-size:48px;margin-bottom:12px;">💭</div>
            <p style="font-size:1.1rem;font-weight:600;">Aucun commentaire pour l'instant.</p>
            <p>Soyez le premier à partager quelque chose !</p>
        </div>
    <?php else: ?>
        <div id="comments-list">
        <?php foreach ($comments as $c):
            $authorName = $c['anonyme'] ? 'Anonyme' : htmlspecialchars(($c['prenom'] ?? '') . ' ' . ($c['nom'] ?? ''));
            $userReact  = $c['user_reaction'];
        ?>
        <div class="forum-card" id="comment-<?= $c['id'] ?>" style="margin-bottom:18px;">
            <!-- En-tête commentaire -->
            <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#7c3aed);
                                display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:16px;flex-shrink:0;">
                        <?= $c['anonyme'] ? '?' : mb_strtoupper(mb_substr($c['prenom'] ?? 'U', 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:14px;color:var(--dark);"><?= $authorName ?></div>
                        <div style="font-size:12px;color:var(--muted);">
                            <?= date('d/m/Y à H:i', strtotime($c['created_at'])) ?>
                        </div>
                    </div>
                </div>
                <?php if ($c['signale']): ?>
                    <span style="background:#fee2e2;color:#b91c1c;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;">⚠️ Signalé</span>
                <?php endif; ?>
            </div>

            <!-- Contenu -->
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:var(--text);"><?= nl2br(htmlspecialchars($c['contenu'])) ?></p>

            <!-- Actions -->
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <!-- Like -->
                <button onclick="react(<?= $c['id'] ?>,'like',this)"
                        class="reaction-btn <?= $userReact==='like' ? 'reaction-active-like' : '' ?>"
                        data-type="like" data-comment="<?= $c['id'] ?>">
                    👍 <span class="like-count-<?= $c['id'] ?>"><?= $c['likes'] ?></span>
                </button>
                <!-- Dislike -->
                <button onclick="react(<?= $c['id'] ?>,'dislike',this)"
                        class="reaction-btn <?= $userReact==='dislike' ? 'reaction-active-dislike' : '' ?>"
                        data-type="dislike" data-comment="<?= $c['id'] ?>">
                    👎 <span class="dislike-count-<?= $c['id'] ?>"><?= $c['dislikes'] ?></span>
                </button>
                <!-- Répondre -->
                <button onclick="toggleReplyForm(<?= $c['id'] ?>)" class="forum-action-btn">
                    💬 Répondre (<?= $c['nb_replies'] ?>)
                </button>
            </div>

            <!-- Formulaire réponse (caché) -->
            <div id="reply-form-<?= $c['id'] ?>" style="display:none;margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
                <form onsubmit="submitReply(event, <?= $c['id'] ?>)">
                    <textarea name="contenu" rows="3"
                              placeholder="Votre réponse..."
                              style="width:100%;padding:12px;border:2px solid var(--border);border-radius:10px;
                                     font-size:14px;font-family:inherit;resize:vertical;outline:none;
                                     background:var(--surface);color:var(--text);box-sizing:border-box;
                                     transition:border-color .2s;"
                              onfocus="this.style.borderColor='var(--primary)'"
                              onblur="this.style.borderColor='var(--border)'"></textarea>
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px;flex-wrap:wrap;gap:8px;">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;font-weight:600;color:var(--muted);">
                            <input type="checkbox" name="anonyme" value="1"
                                   style="width:15px;height:15px;accent-color:var(--primary);cursor:pointer;">
                            Publier anonymement
                        </label>
                        <div style="display:flex;gap:8px;">
                            <button type="button" onclick="toggleReplyForm(<?= $c['id'] ?>)"
                                    style="padding:8px 16px;border-radius:8px;border:2px solid var(--border);background:var(--surface);color:var(--text);font-size:13px;font-weight:700;cursor:pointer;">
                                Annuler
                            </button>
                            <button type="submit" class="primary-btn" style="padding:8px 16px;font-size:13px;">
                                Publier la réponse
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Réponses existantes -->
            <?php if (!empty($c['replies'])): ?>
            <div class="replies-container" id="replies-<?= $c['id'] ?>" style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
                <?php foreach ($c['replies'] as $r):
                    $rName = $r['anonyme'] ? 'Anonyme' : htmlspecialchars(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? ''));
                ?>
                <div class="reply-item" style="display:flex;gap:10px;margin-bottom:14px;padding:12px;
                                               background:var(--surface);border-radius:10px;border-left:3px solid var(--primary);">
                    <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#db2777);
                                display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:13px;flex-shrink:0;">
                        <?= $r['anonyme'] ? '?' : mb_strtoupper(mb_substr($r['prenom'] ?? 'U', 0, 1)) ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:700;font-size:13px;color:var(--dark);"><?= $rName ?></div>
                        <div style="font-size:11px;color:var(--muted);margin-bottom:6px;"><?= date('d/m/Y à H:i', strtotime($r['created_at'])) ?></div>
                        <p style="margin:0 0 8px;font-size:14px;line-height:1.5;color:var(--text);"><?= nl2br(htmlspecialchars($r['contenu'])) ?></p>
                        <div style="display:flex;gap:10px;">
                            <button onclick="react(<?= $r['id'] ?>,'like',this)"
                                    class="reaction-btn-sm <?= $r['user_reaction']==='like' ? 'reaction-active-like' : '' ?>"
                                    data-type="like" data-comment="<?= $r['id'] ?>">
                                👍 <span class="like-count-<?= $r['id'] ?>"><?= $r['likes'] ?></span>
                            </button>
                            <button onclick="react(<?= $r['id'] ?>,'dislike',this)"
                                    class="reaction-btn-sm <?= $r['user_reaction']==='dislike' ? 'reaction-active-dislike' : '' ?>"
                                    data-type="dislike" data-comment="<?= $r['id'] ?>">
                                👎 <span class="dislike-count-<?= $r['id'] ?>"><?= $r['dislikes'] ?></span>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="replies-container" id="replies-<?= $c['id'] ?>"></div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:8px;margin-top:28px;flex-wrap:wrap;">
        <?php if ($page > 1): ?>
            <a href="index.php?page=forum&sort=<?= $sort ?>&p=<?= $page-1 ?>"
               style="padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;background:var(--card);border:2px solid var(--border);color:var(--text);">← Précédent</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="index.php?page=forum&sort=<?= $sort ?>&p=<?= $p ?>"
               style="padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;
                      <?= $p===$page ? 'background:var(--primary);color:#fff;' : 'background:var(--card);border:2px solid var(--border);color:var(--text);' ?>">
                <?= $p ?>
            </a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="index.php?page=forum&sort=<?= $sort ?>&p=<?= $page+1 ?>"
               style="padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;background:var(--card);border:2px solid var(--border);color:var(--text);">Suivant →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    </div><!-- /.wrapper centré -->

</main>

<style>
.forum-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 22px;
    box-shadow: var(--shadow);
    transition: box-shadow .2s;
}
.forum-card:hover { box-shadow: 0 6px 24px rgba(0,0,0,.1); }

.reaction-btn {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 14px; border-radius: 20px; border: 2px solid var(--border);
    background: var(--surface); color: var(--text);
    font-size: 13px; font-weight: 700; cursor: pointer;
    transition: all .15s;
}
.reaction-btn:hover { border-color: var(--primary); }
.reaction-active-like    { background:#dcfce7; border-color:#16a34a!important; color:#166534; }
.reaction-active-dislike { background:#fee2e2; border-color:#b91c1c!important; color:#b91c1c; }

.reaction-btn-sm {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 10px; border-radius: 16px; border: 1.5px solid var(--border);
    background: var(--card); color: var(--text);
    font-size: 12px; font-weight: 700; cursor: pointer;
    transition: all .15s;
}
.reaction-btn-sm:hover { border-color: var(--primary); }

.forum-action-btn {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 14px; border-radius: 20px; border: 2px solid var(--border);
    background: var(--surface); color: var(--muted);
    font-size: 13px; font-weight: 700; cursor: pointer;
    transition: all .15s;
}
.forum-action-btn:hover { border-color: var(--primary); color: var(--primary); }
</style>

<script>
// ── Poster un commentaire principal ──────────────────────────
document.getElementById('form-comment').addEventListener('submit', function(e) {
    e.preventDefault();
    const contenu  = document.getElementById('comment-contenu').value.trim();
    const anonyme  = document.getElementById('comment-anonyme').checked ? '1' : '0';
    const msgEl    = document.getElementById('comment-msg');
    const btn      = document.getElementById('btn-submit-comment');

    if (!contenu) {
        showMsg(msgEl, '⚠️ Le commentaire ne peut pas être vide.', '#fef3c7', '#92400e');
        return;
    }

    btn.disabled = true; btn.textContent = 'Publication...';

    const fd = new FormData();
    fd.append('contenu', contenu);
    fd.append('anonyme', anonyme);

    fetch('index.php?page=api_forum_store', { method:'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showMsg(msgEl, '✅ Commentaire publié ! La page va se rafraîchir…', '#dcfce7', '#166534');
                document.getElementById('comment-contenu').value = '';
                document.getElementById('comment-anonyme').checked = false;
                setTimeout(() => location.reload(), 1200);
            } else {
                showMsg(msgEl, '❌ Erreur : ' + (data.message || 'Inconnu'), '#fee2e2', '#b91c1c');
            }
        })
        .catch(() => showMsg(msgEl, '❌ Erreur réseau.', '#fee2e2', '#b91c1c'))
        .finally(() => { btn.disabled = false; btn.textContent = 'Publier le commentaire'; });
});

// ── Répondre ─────────────────────────────────────────────────
function toggleReplyForm(commentId) {
    const el = document.getElementById('reply-form-' + commentId);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    if (el.style.display === 'block') el.querySelector('textarea').focus();
}

function submitReply(e, parentId) {
    e.preventDefault();
    const form    = e.target;
    const contenu = form.querySelector('textarea').value.trim();
    const anonyme = form.querySelector('[name="anonyme"]').checked ? '1' : '0';

    if (!contenu) return;

    const fd = new FormData();
    fd.append('contenu',   contenu);
    fd.append('anonyme',   anonyme);
    fd.append('parent_id', parentId);

    fetch('index.php?page=api_forum_store', { method:'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Insérer la réponse dynamiquement
                const repliesContainer = document.getElementById('replies-' + parentId);
                const html = `
                    <div class="reply-item" style="display:flex;gap:10px;margin-bottom:14px;padding:12px;
                             background:var(--surface);border-radius:10px;border-left:3px solid var(--primary);">
                        <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#db2777);
                                    display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:13px;flex-shrink:0;">
                            ${anonyme==='1' ? '?' : '<?= mb_strtoupper(mb_substr($_SESSION['user']['prenom'] ?? 'U', 0, 1)) ?>'}
                        </div>
                        <div style="flex:1;">
                            <div style="font-weight:700;font-size:13px;color:var(--dark);">${anonyme==='1' ? 'Anonyme' : '<?= htmlspecialchars(($_SESSION['user']['prenom'] ?? '') . ' ' . ($_SESSION['user']['nom'] ?? '')) ?>'}</div>
                            <div style="font-size:11px;color:var(--muted);margin-bottom:6px;">À l'instant</div>
                            <p style="margin:0;font-size:14px;line-height:1.5;color:var(--text);">${contenu.replace(/\n/g,'<br>')}</p>
                        </div>
                    </div>`;
                repliesContainer.insertAdjacentHTML('beforeend', html);
                form.querySelector('textarea').value = '';
                toggleReplyForm(parentId);
                // Mettre à jour le compteur
                const btn = document.querySelector(`button[onclick="toggleReplyForm(${parentId})"]`);
                if (btn) {
                    const match = btn.textContent.match(/\((\d+)\)/);
                    if (match) btn.textContent = `💬 Répondre (${parseInt(match[1])+1})`;
                }
            }
        })
        .catch(err => console.error(err));
}

// ── Réactions ─────────────────────────────────────────────────
function react(commentId, type, btn) {
    const fd = new FormData();
    fd.append('comment_id', commentId);
    fd.append('type', type);

    fetch('index.php?page=api_forum_react', { method:'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Mettre à jour les compteurs
                const likeEl    = document.querySelector('.like-count-' + commentId);
                const dislikEl  = document.querySelector('.dislike-count-' + commentId);
                if (likeEl)   likeEl.textContent   = data.likes;
                if (dislikEl) dislikEl.textContent  = data.dislikes;

                // Mettre à jour l'état visuel des boutons du même commentaire
                document.querySelectorAll(`[data-comment="${commentId}"]`).forEach(b => {
                    b.classList.remove('reaction-active-like','reaction-active-dislike');
                    if (data.user_reaction && b.dataset.type === data.user_reaction) {
                        b.classList.add('reaction-active-' + data.user_reaction);
                    }
                });
            }
        })
        .catch(err => console.error(err));
}

// ── Helper message ────────────────────────────────────────────
function showMsg(el, text, bg, color) {
    el.textContent = text;
    el.style.background = bg;
    el.style.color = color;
    el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 4000);
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
