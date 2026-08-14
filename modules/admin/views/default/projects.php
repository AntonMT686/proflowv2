<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Project Management';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Projects']];
$user = Yii::$app->user->identity;
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Project Management</h4>
      <p class="page-subtitle">Create, configure, and manage projects</p>
    </div>
    <?php if ($user->isAdmin()): ?>
    <a href="<?= Url::to(['default/create-project']) ?>" class="btn-pf btn-pf-primary">
      <i class="fas fa-plus"></i> Create Project
    </a>
    <?php endif; ?>
  </div>

  <div class="pf-card">
    <div class="pf-card-body p-0">
      <?php if ($dataProvider->totalCount > 0): ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th>Project</th>
              <th>PM</th>
              <th>Status</th>
              <th>Priority</th>
              <th>Progress</th>
              <th>Tasks</th>
              <th>Timeline</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->getModels() as $p): $stats = $p->getTaskStats(); ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="project-icon" style="width:36px;height:36px;font-size:11px;background:<?= $p->status === 'active' ? 'linear-gradient(135deg, #18A558, #20c997)' : 'linear-gradient(135deg, #6c757d, #adb5bd)' ?>">
                    <?= strtoupper(substr($p->code, -3)) ?>
                  </span>
                  <div>
                    <div class="fw-600" style="font-size:13px">
                      <a href="<?= Url::to(['default/project-config', 'id' => $p->id]) ?>" style="color:var(--text-primary);text-decoration:none"><?= Html::encode($p->name) ?></a>
                    </div>
                    <div style="font-size:11px;color:var(--text-muted)"><?= Html::encode($p->code) ?></div>
                  </div>
                </div>
              </td>
              <td><?= $p->pm ? Html::encode($p->pm->full_name) : '<span class="text-muted">Unassigned</span>' ?></td>
              <td><?= $p->getStatusBadge() ?></td>
              <td><?= $p->getPriorityBadge() ?></td>
              <td style="min-width:120px">
                <div class="d-flex align-items-center gap-2">
                  <div class="pf-progress flex-grow-1" style="width:80px">
                    <div class="pf-progress-bar <?= $p->progress >= 100 ? 'success' : ($p->progress > 0 ? '' : '') ?>" style="width:<?= $p->progress ?>%"></div>
                  </div>
                  <span style="font-size:11px;color:var(--text-muted)"><?= $p->progress ?>%</span>
                </div>
              </td>
              <td style="font-size:12px;color:var(--text-muted)">
                <?= $stats['total'] ?> total
                <?php if ($stats['overdue'] > 0): ?>
                <br><span style="color:var(--pf-danger)"><?= $stats['overdue'] ?> overdue</span>
                <?php endif; ?>
              </td>
              <td style="font-size:12px;color:var(--text-muted)">
                <?php if ($p->start_date): ?><?= Yii::$app->formatter->asDate($p->start_date) ?><?php endif; ?>
                <?php if ($p->end_date): ?> &rarr; <?= Yii::$app->formatter->asDate($p->end_date) ?><?php endif; ?>
              </td>
              <td class="text-end">
                <div class="d-flex gap-1 justify-content-end">
                  <a href="<?= Url::to(['default/project-config', 'id' => $p->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="Configure">
                    <i class="fas fa-cog"></i>
                  </a>
                  <a href="<?= Url::to(['task/index', 'TaskSearch' => ['project_id' => $p->id]]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="View Tasks">
                    <i class="fas fa-tasks"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-folder-open"></i>
        <p>No projects yet. Create the first project to get started.</p>
        <?php if ($user->isAdmin()): ?>
        <a href="<?= Url::to(['default/create-project']) ?>" class="btn-pf btn-pf-primary mt-3">
          <i class="fas fa-plus"></i> Create Project
        </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($dataProvider->pagination->totalCount > $dataProvider->pagination->pageSize): ?>
    <div class="pf-card-body border-top pt-3 pb-3">
      <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination mb-0'], 'linkOptions' => ['class' => 'page-link'], 'activePageCssClass' => 'active', 'disabledPageCssClass' => 'disabled', 'prevPageLabel' => '&laquo;', 'nextPageLabel' => '&raquo;']) ?>
    </div>
    <?php endif; ?>
  </div>
</div>
