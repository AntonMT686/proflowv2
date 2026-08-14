<?php
/** @var yii\web\View $this */
/** @var app\models\Task $task */
/** @var array $phases */
/** @var array $members */
/** @var app\models\Project $project */
/** @var array $requirements */
/** @var array $designs */
/** @var array $devTasks */
/** @var array $testCases */
/** @var array $planActivities */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\ActiveForm;

$this->title = 'Update ' . $task->getTaskId();
$this->params['breadcrumbs'] = [['label' => 'Tasks', 'url' => ['task/index']], ['label' => $task->getTaskId(), 'url' => ['task/view', 'id' => $task->id]], 'Update'];
?>
<div class="task-update">
  <div class="page-header"><h4 class="mb-0">Update Task</h4></div>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['fieldConfig' => [
        'options' => ['class' => 'pf-form-group'],
        'labelOptions' => ['class' => 'pf-label'],
        'inputOptions' => ['class' => 'pf-input'],
        'errorOptions' => ['class' => 'invalid-feedback d-block', 'style' => ['font-size' => '12px']],
      ]]); ?>
      <?= $form->field($task, 'title')->textInput(['maxlength' => 255, 'class' => 'pf-input']) ?>
      <?= $form->field($task, 'description')->textarea(['rows' => 4, 'class' => 'pf-textarea']) ?>
      <div class="d-flex gap-3 flex-wrap">
        <div style="flex:1;min-width:180px"><?= $form->field($task, 'phase_id')->dropDownList(\yii\helpers\ArrayHelper::map($phases, 'id', 'name'), ['prompt' => 'Select Phase', 'class' => 'pf-select', 'id' => 'task-phase-id', 'onchange' => 'toggleModuleRef()']) ?></div>
        <div style="flex:1;min-width:180px"><?= $form->field($task, 'assigned_to')->dropDownList(\yii\helpers\ArrayHelper::map($members, 'id', 'full_name'), ['prompt' => 'Assign To', 'class' => 'pf-select']) ?></div>
        <div style="flex:1;min-width:180px"><?= $form->field($task, 'priority')->dropDownList(['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'], ['class' => 'pf-select']) ?></div>
      </div>
      <div class="d-flex gap-3 flex-wrap">
        <div style="flex:1;min-width:180px"><?= $form->field($task, 'status')->dropDownList(['open'=>'Open','in_progress'=>'In Progress','review'=>'Review','completed'=>'Completed','on_hold'=>'On Hold','cancelled'=>'Cancelled'], ['class' => 'pf-select']) ?></div>
        <div style="flex:1;min-width:180px"><?= $form->field($task, 'progress')->input('number', ['min' => 0, 'max' => 100, 'class' => 'pf-input']) ?></div>
      </div>
      <div class="d-flex gap-3 flex-wrap">
        <div style="flex:1;min-width:180px"><?= $form->field($task, 'start_date')->input('date', ['class' => 'pf-input']) ?></div>
        <div style="flex:1;min-width:180px"><?= $form->field($task, 'due_date')->input('date', ['class' => 'pf-input']) ?></div>
      </div>
      <div class="pf-field-group mb-3">
        <label class="pf-label">Link to Plan Activity</label>
        <select name="Task[plan_activity_id]" class="pf-select">
          <option value="">None</option>
          <?php foreach ($planActivities as $pa): ?>
          <option value="<?= $pa->id ?>" <?= $task->plan_activity_id == $pa->id ? 'selected' : '' ?> style="border-left:3px solid <?= $pa->phase ? $pa->phase->color : '#6c757d' ?>">
            <?= Html::encode($pa->plan ? $pa->plan->name . ' > ' : '') . Html::encode($pa->title) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">Links this task to a planned activity for traceability</div>
      </div>
      <div class="d-flex gap-3 flex-wrap" id="module-ref-container" style="display:none">
        <div style="flex:1;min-width:250px">
          <label class="pf-label">Linked Module Record</label>
          <input type="hidden" name="module_ref_type" id="module-ref-type" value="<?= $task->module_ref_type ?>">
          <select name="module_ref_id" id="module-ref-id" class="pf-select">
            <option value="">None</option>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2 mt-4">
        <?= Html::submitButton('<i class="fas fa-save"></i>Save', ['class' => 'btn-pf btn-pf-primary']) ?>
        <?= Html::a('Cancel', ['task/view', 'id' => $task->id], ['class' => 'btn-pf btn-pf-secondary']) ?>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>

<script>
var moduleData = {
  REQUIREMENT: <?= json_encode(array_map(function($r) { return ['id' => $r->id, 'label' => $r->req_id . ' - ' . mb_substr($r->title, 0, 50)]; }, $requirements)) ?>,
  DESIGN: <?= json_encode(array_map(function($d) { return ['id' => $d->id, 'label' => $d->design_id . ' - ' . mb_substr($d->page_name, 0, 50)]; }, $designs)) ?>,
  DEVELOPMENT: <?= json_encode(array_map(function($t) { return ['id' => $t->id, 'label' => $t->dev_id . ' - ' . mb_substr($t->title, 0, 50)]; }, $devTasks)) ?>,
  TESTING: <?= json_encode(array_map(function($t) { return ['id' => $t->id, 'label' => $t->tc_id . ' - ' . mb_substr($t->title, 0, 50)]; }, $testCases)) ?>
};
var phaseCodes = {};
<?php foreach ($phases as $p): ?>
phaseCodes[<?= $p->id ?>] = '<?= $p->code ?>';
<?php endforeach; ?>
var currentRefType = '<?= $task->module_ref_type ?>';
var currentRefId = '<?= $task->module_ref_id ?>';

function toggleModuleRef() {
  var phaseId = document.getElementById('task-phase-id').value;
  var code = phaseCodes[phaseId];
  var container = document.getElementById('module-ref-container');
  var typeInput = document.getElementById('module-ref-type');
  var idSelect = document.getElementById('module-ref-id');

  if (code && moduleData[code] && moduleData[code].length > 0) {
    typeInput.value = code;
    idSelect.innerHTML = '<option value="">None</option>';
    moduleData[code].forEach(function(item) {
      var selected = (code === currentRefType && item.id == currentRefId) ? ' selected' : '';
      idSelect.innerHTML += '<option value="' + item.id + '"' + selected + '>' + item.label + '</option>';
    });
    container.style.display = '';
  } else {
    typeInput.value = '';
    idSelect.innerHTML = '<option value="">None</option>';
    container.style.display = 'none';
  }
}
document.addEventListener('DOMContentLoaded', toggleModuleRef);
</script>
