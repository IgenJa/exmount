<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

/** @var array $entity */
/** @var string $kind */
/** @var string $action */
$audience = (string) ($entity['target_audience'] ?? 'vegyes');
$count = (int) old('participant_count', 1);
if ($count < 1) {
    $count = 1;
}
$posted = old('participants', []);
if (!is_array($posted)) {
    $posted = [];
}
while (count($posted) < $count) {
    $posted[] = ['full_name' => '', 'is_child' => $audience === 'gyerek' ? '1' : '', 'age_group_id' => ''];
}
$contactLabel = $audience === 'gyerek' ? 'Szülő vagy gondviselő neve' : ($audience === 'vegyes' ? 'Kapcsolattartó neve' : 'Név');
$emailLabel = $audience === 'gyerek' ? 'Szülő vagy gondviselő e-mail címe' : 'E-mail cím';
$phoneLabel = $audience === 'gyerek' ? 'Szülő vagy gondviselő telefonszáma' : 'Telefonszám';
?>
<form class="form-panel stack" method="post" action="<?= e(url($action)) ?>" data-registration>
    <?= csrf_field() ?>
    <input type="hidden" name="entity_id" value="<?= (int) $entity['id'] ?>">
    <input type="hidden" name="kind" value="<?= e($kind) ?>">
    <p class="hp-field" aria-hidden="true"><label>Cégweboldal <input type="text" name="company_website" tabindex="-1" autocomplete="off"></label></p>
    <?php render_errors(); ?>
    <label class="field" for="contact_name"><span><?= e($contactLabel) ?> *</span>
        <input id="contact_name" name="contact_name" required maxlength="150" autocomplete="name" value="<?= e(old('contact_name')) ?>">
    </label>
    <label class="field" for="email"><span><?= e($emailLabel) ?> *</span>
        <input id="email" type="email" name="email" required maxlength="190" autocomplete="email" value="<?= e(old('email')) ?>">
    </label>
    <label class="field" for="phone"><span><?= e($phoneLabel) ?> *</span>
        <input id="phone" type="tel" name="phone" required maxlength="40" autocomplete="tel" value="<?= e(old('phone')) ?>">
    </label>
    <label class="field" for="participant_count"><span>Résztvevők száma *</span>
        <input id="participant_count" type="number" min="1" max="30" name="participant_count" required data-participant-count value="<?= (int) $count ?>">
    </label>
    <p class="help">A létszám módosítása után a mezők frissülnek. JavaScript nélkül használja a frissítés gombot.</p>
    <button type="submit" name="refresh_fields" value="1" formnovalidate formaction="<?= e($refreshAction ?? '') ?>">Résztvevő mezők frissítése</button>
    <div data-participant-holder>
        <?php foreach ($posted as $index => $person): ?>
            <?php if ($index >= $count) { break; } ?>
            <fieldset class="participant-block" data-participant>
                <legend data-person-label><?= (int) $index + 1 ?>. résztvevő</legend>
                <label class="field" for="pname-<?= (int) $index ?>"><span>Résztvevő neve *</span>
                    <input id="pname-<?= (int) $index ?>" name="participants[<?= (int) $index ?>][full_name]" maxlength="150" value="<?= e($person['full_name'] ?? '') ?>">
                </label>
                <?php if ($audience === 'vegyes'): ?>
                    <label class="field" for="pchild-<?= (int) $index ?>"><span>Résztvevő</span>
                        <select id="pchild-<?= (int) $index ?>" name="participants[<?= (int) $index ?>][is_child]" data-child-toggle>
                            <option value="0"<?= selected_if($person['is_child'] ?? '0', '0') ?>>Felnőtt</option>
                            <option value="1"<?= selected_if($person['is_child'] ?? '0', '1') ?>>Gyerek</option>
                        </select>
                    </label>
                <?php elseif ($audience === 'gyerek'): ?>
                    <input type="hidden" name="participants[<?= (int) $index ?>][is_child]" value="1">
                <?php endif; ?>
                <?php if ($audience !== 'felnott'): ?>
                    <label class="field<?= ($audience === 'vegyes' && (string) ($person['is_child'] ?? '0') !== '1') ? ' hidden' : '' ?>" data-age-field for="page-<?= (int) $index ?>"><span>Életkori csoport</span>
                        <select id="page-<?= (int) $index ?>" name="participants[<?= (int) $index ?>][age_group_id]">
                            <option value="">Válasszon</option>
                            <?php foreach ($entity['age_groups'] as $group): ?>
                                <option value="<?= (int) $group['id'] ?>"<?= selected_if($person['age_group_id'] ?? '', $group['id']) ?>><?= e($group['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
            </fieldset>
        <?php endforeach; ?>
    </div>
    <template data-participant-template>
        <fieldset class="participant-block" data-participant>
            <legend data-person-label>Résztvevő</legend>
            <label class="field" for="pname"><span>Résztvevő neve *</span>
                <input id="pname" name="participants[__index__][full_name]" maxlength="150">
            </label>
            <?php if ($audience === 'vegyes'): ?>
                <label class="field" for="pchild"><span>Résztvevő</span>
                    <select id="pchild" name="participants[__index__][is_child]" data-child-toggle>
                        <option value="0">Felnőtt</option>
                        <option value="1">Gyerek</option>
                    </select>
                </label>
            <?php elseif ($audience === 'gyerek'): ?>
                <input type="hidden" name="participants[__index__][is_child]" value="1">
            <?php endif; ?>
            <?php if ($audience !== 'felnott'): ?>
                <label class="field" data-age-field for="page"><span>Életkori csoport</span>
                    <select id="page" name="participants[__index__][age_group_id]">
                        <option value="">Válasszon</option>
                        <?php foreach ($entity['age_groups'] as $group): ?>
                            <option value="<?= (int) $group['id'] ?>"><?= e($group['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
        </fieldset>
    </template>
    <label class="field" for="comments"><span>Megjegyzés</span>
        <textarea id="comments" name="comments" maxlength="2000"><?= e(old('comments')) ?></textarea>
    </label>
    <label class="check"><input type="checkbox" name="privacy" value="1" required <?= checked_if(old('privacy')) ?>> Elfogadom az <a href="<?= e(url('adatkezeles.php')) ?>">adatkezelési tájékoztatót</a>.</label>
    <button type="submit">Jelentkezés elküldése</button>
</form>
