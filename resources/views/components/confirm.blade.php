@props(['field', 'other' => ''])
@php
    $otherFields = $other ? array_map('trim', explode(',', $other)) : [];
    $otherFieldsJson = json_encode($otherFields);
    $allFields = array_merge([$field], $otherFields);
    $allFieldsJson = json_encode($allFields);
@endphp

<div class="wg wgp3" data-tip="確認人" 
    x-data="{
        get latestConfirm() {
            const fields = {{ $allFieldsJson }};
            let latest = null;
            let latestTime = null;
            
            fields.forEach(f => {
                const confirm = this.data.confirmed[f];
                if (confirm && confirm[1]) {
                    const time = new Date(confirm[1]);
                    if (!latestTime || time > latestTime) {
                        latestTime = time;
                        latest = confirm;
                    }
                }
            });
            return latest;
        }
    }"
    x-show="latestConfirm"
    x-text="latestConfirm?.[0]"
    @click="changes('{{ $field }}', 2, null, {{ $otherFieldsJson }})"></div>
    
<div class="wg wgp4" data-tip="確認時間" 
    x-data="{
        get latestConfirm() {
            const fields = {{ $allFieldsJson }};
            let latest = null;
            let latestTime = null;
            
            fields.forEach(f => {
                const confirm = this.data.confirmed[f];
                if (confirm && confirm[1]) {
                    const time = new Date(confirm[1]);
                    if (!latestTime || time > latestTime) {
                        latestTime = time;
                        latest = confirm;
                    }
                }
            });
            return latest;
        }
    }"
    x-show="latestConfirm"
    x-text="latestConfirm?.[1]"
    @click="changes('{{ $field }}', 2, null, {{ $otherFieldsJson }})"></div>