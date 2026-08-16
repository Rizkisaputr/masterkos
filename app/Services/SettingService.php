<?php
namespace App\Services;
use App\Models\Setting;
class SettingService
{
    public function get(string $group): array { return Setting::where('group', $group)->value('values') ?? []; }
    public function update(string $group, array $values): Setting { return Setting::updateOrCreate(['group'=>$group], ['values'=>$values]); }
}
