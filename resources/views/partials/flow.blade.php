@php
    extract($flow);
    $nextStepType = $nextStep['type'] ?? 'end';
    $nextStepUsers = $nextStep['users'] ?? [];
    $nextStepSteps = $nextStep['steps'] ?? [];
@endphp

<!--流程處理-->
<div>
    <!-- <input type="hidden" name="assignment_id" value=""> -->

    <div class="font-bold ft15">{{ __('approval.流程處理') }}</div>

    @if (!$isCreate && $logs && $logs->count())
        <!--處理紀錄-->
        <div class="flow_comment ft14">
            <table
                class="table border border-gray-300 border-collapse rounded-lg overflow-hidden input9 [&_th]:border [&_td]:border [&_th]:border-gray-300 [&_td]:border-gray-300 [&_td]:px-2 [&_td]:py-2 [&_th]:px-2 [&_th]:py-2">
                <colgroup>
                    <col style="width: 135px;">
                    <col style="width: 110px;">
                    <col style="width: 120px;">
                    <col style="width: 87px;">
                    <col style="width: auto;">
                </colgroup>
                <!--處理紀錄-->
                <tr>
                    <th class="text-center">時間</th>
                    <th class="text-center">節點名稱</th>
                    <th class="text-center">處理人員</th>
                    <th class="text-center">操作</th>
                    <th>處理意見</th>
                </tr>
                @foreach ($logs as $log)
                    <tr>
                        <td class="text-center">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                        <td class="text-center">{{ $log->step->step_name }}</td>
                        <td class="text-center">{{ $log->user->name }}<span
                                class="gray2">({{ $log->user->account_id }}) </span></td>
                        <td class="text-center" x-text="getApprovalSubmitLabel('{{ $log->action }}')"></td>
                        <td>
                            <div>{!! nl2br(e($log->comment)) !!}</div>
                            @if ($log->attachments && $log->attachments->count())
                                <div class="mt-2">
                                    <div class="flex flex-col gap-2 bg-print">
                                        @foreach ($log->attachments as $attachment)
                                            <a href="{{ $attachment->url() }}" target="_blank"
                                                class="flex items-center gap-3 p-3 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-blue-400 transition-all group">
                                                <div
                                                    class="flex-shrink-0 w-5 h-5 flex items-center justify-center bg-blue-100 rounded-lg group-hover:bg-blue-200">
                                                    <i class="mime-icon {{ $attachment->type() }}"></i>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <div class="font-medium text-gray-900 md:truncate max-w-[250px]">
                                                        {{ $attachment->filename }}</div>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <i
                                                        class="fa-solid fa-download text-gray-400 group-hover:text-blue-600"></i>
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                @if ($status == 3 && $request)
                    <tr>
                        <td class="text-center">{{ $request->completed_at->format('Y-m-d H:i') }}</td>
                        <td class="text-center">結束</td>
                        <td class="text-center gray2">系統</td>
                        <td class="text-center green">已完成</td>
                        <td>已完成所有流程，流程結束。</td>
                    </tr>
                @endif
                @if ($status == 4 && $request)
                    <tr>
                        <td class="text-center">{{ $request->completed_at->format('Y-m-d H:i') }}</td>
                        <td class="text-center">結束</td>
                        <td class="text-center gray2">系統</td>
                        <td class="text-center red">已駁回</td>
                        <td>流程已被駁回，流程結束。</td>
                    </tr>
                @endif
            </table>
        </div>
    @endif

    <!--流程圖-->
    <div x-ref="flow" class="vue-flows no-print" style="height: {{ $height ?? '80px' }}!important;margin-top: 10px;">
    </div>

    <!--處理-->
    <div class="flow_comment no-print ft14">
        <table
            class="table border border-gray-300 border-collapse rounded-lg overflow-hidden input9 [&_th]:border [&_td]:border [&_th]:border-gray-300 [&_td]:border-gray-300 [&_td]:px-2 [&_td]:py-2 [&_th]:px-2 [&_th]:py-2">
            <colgroup>
                <col style="width: 135px;">
                <col style="width: auto;">
            </colgroup>

            <!--申請人-->
            <tr>
                <td><b>{{ __('approval.申請人') }}</b></td>
                @if ($isCreate)
                    <td>{{ Auth::user()->name }}<span
                            class="gray2">({{ Auth::user()->account_id }},{{ Auth::user()->person->department->dept_name }}
                            {{ Auth::user()->person->post->post_name }})</span></td>
                @elseif ($request && $request->creator)
                    <td>{{ $request->creator->name }}<span
                            class="gray2">({{ $request->creator->account_id }},{{ $request->creator->person->department->dept_name }}
                            {{ $request->creator->person->post->post_name }}) </span>
                        @if ($request->creator->id === Auth::id())
                            <b class="green_dv">本人</b>
                        @endif
                    </td>
                @else
                    <td class="gray2">尚未提交簽核流程</td>
                @endif
            </tr>

            @if (!$isCreate)

                {{-- 當前處理人 --}}
                @if ($currentUsers && $currentUsers->count())
                    <tr>
                        <td><b>當前處理人</b></td>
                        <td>
                            @foreach ($currentUsers as $user)
                                @if (auth()->user()->isSuperAdmin() || Session::has('ImpersonatedUser'))
                                    <div class="xblue" @click="impersonate('{{ $user->account_id }}')">
                                        {{ $user->name }}<span
                                            class="gray2 xblue">({{ $user->account_id }},{{ $user->person->department->dept_name ?? '' }}
                                            {{ $user->person->post->post_name ?? '' }})</span></div>
                                @else
                                    <div>{{ $user->name }}<span
                                            class="gray2">({{ $user->account_id }},{{ $user->person->department->dept_name ?? '' }}
                                            {{ $user->person->post->post_name ?? '' }})</span></div>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @endif

                {{-- 當前處理人 --}}
                @if ($currentUsers && in_array(Auth::id(), $currentUsers->pluck('id')->toArray()))
                    <!--下個動作-->
                    <tr>
                        <td><b>核准後即將流向</b></td>
                        <td>
                            <!--通過-->
                            <div>
                                @if ($nextStepType === 'normal')
                                    @php
                                        $stepRoles = $nextStep['stepRoles'];
                                        $hasFormField = $stepRoles->role_type == 3; //表單欄位人員
                                        $formField = $stepRoles->form_field;
                                    @endphp
                                    @if ($hasFormField && $formField)
                                        <div>
                                            <input type="hidden" value="{{ $formField }}" x-ref="specField" />
                                            <span>表單欄位指定<span x-text="specNameLabel"></span>：</span>
                                            <span x-text="specName" />
                                        </div>
                                    @else
                                        @foreach ($nextStepUsers as $user)
                                            <div>{{ $user->name }}<span
                                                    class="gray2">({{ $user->account_id }},{{ $user->person->department->dept_name }}
                                                    {{ $user->person->post->post_name }})</span></div>
                                        @endforeach
                                    @endif
                                @endif
                                @if ($nextStepType === 'decision')
                                    <div class="flex flex-col gap-1">
                                        <div>請選擇下一節點</div>
                                        @foreach ($nextStepSteps as $step)
                                            <label class="checkbox-wrapper">
                                                <input type="radio" name="nextStep" value="{{ $step->toStep->id }}"
                                                    x-model="nextStep" required />
                                                <span class="text-sm">{{ $step->toStep->step_name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($nextStepType === 'end')
                                    <div class="">流程結束</div>
                                    <!-- <div class="green"><i class="fa-solid fa-circle-check"></i> 已完成所有流程，流程結束。</div> -->
                                @endif
                            </div>



                            <!--退回-->
                            <div id="backDiv" class="hidden">
                                <div class="flex flex-col w-full input8">
                                    <label class="label block text-left ft14">退回節點</label>
                                    <select name="backToStepId" x-model="backToStepId" x-ref="backToStepId"
                                        class="select input w-auto cursor-pointer">
                                        <!-- <option value="">請選擇</option> -->
                                        @foreach ($backSteps as $step)
                                            <option value="{{ $step['step_id'] }}">{{ $step['step_name'] }}
                                                [{{ $step['user_name'] }}]</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex flex-col w-full">
                                    <label class="label block text-left ft14">退回類型</label>
                                    <div class="flex flex-col gap-1">
                                        <label class="checkbox-wrapper">
                                            <input type="radio" name="backType" x-model="backType" value="1"
                                                checked required />
                                            <span class="text-sm">退回的節點通過後，返回我</span>
                                        </label>
                                        <label class="checkbox-wrapper">
                                            <input type="radio" name="backType" x-model="backType" value="2"
                                                required />
                                            <span class="text-sm">退回的節點通過後，按順序流轉</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div id="userDiv" class="hidden">
                                <div class="flex flex-col w-full input8">
                                    <label class="label block text-left ft14">選擇人員</label>
                                    <select name="user" class="tomselect_flow">
                                        <option value="">請選擇人員</option>
                                        @foreach ($users as $user)
                                            <option value="{{ $user['id'] }}">{{ $user['name'] }}
                                                [{{ $user['account_id'] }}]</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div id="usersDiv" class="hidden">
                                <div class="flex flex-col w-full input8 white-ts">
                                    <label class="label block text-left ft14">選擇人員</label>
                                    <select name="users[]" multiple class="tomselect_flow">
                                        @foreach ($users as $user)
                                            <option value="{{ $user['id'] }}">{{ $user['name'] }}
                                                [{{ $user['account_id'] }}]</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <!--轉他人處理 加簽 詢問意見-->
                            <!-- <div x-show="['transfer', 'add_sign', 'inquiry'].includes(approvalAction)" style="display: none;">
                            <div class="w-[150px]">
                                <select name="user" class="tomselect" style="--size: calc(var(--size-field, 0.25rem) * 8);">
                                    <option value="">請選擇人員</option>
                                    @foreach ($users as $user)
<option value="{{ $user['id'] }}">{{ $user['name'] }} [{{ $user['account_id'] }}]</option>
@endforeach
                                </select>
                            </div>
                        </div> -->
                        </td>
                    </tr>

                    @if (!$isStart)
                        <tr>
                            <td><b>自動關閉</b></td>
                            <td>
                                <div class="flex gap-2 items-stretch">
                                    <label class="checkbox-wrapper">
                                        <input type="checkbox" value="autoClose" x-model="autoClose"
                                            @change="setAutoClose($event.target.checked)" />
                                        <span class="text-sm">審核完自動關閉視窗(會記憶)</span>
                                    </label>
                                </div>
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td><b>附件</b></td>
                        <td>
                            <!-- <input type="file" name="comment_attachments[]" multiple> -->
                            <input type="file" class="filepond" name="comment_attachments[]" multiple
                                data-max-files="10" data-max-file-size="10MB">
                        </td>
                    </tr>
                @endif

                {{-- 新建且有權限新增 --}}
            @elseif($havePermit)
                <tr>
                    <td><b>{{ __('approval.即將流向') }}</b></td>
                    <td>
                        @if ($nextStepType === 'normal')
                            @php
                                $stepRoles = $nextStep['stepRoles'];
                                $hasFormField = $stepRoles->role_type == 3; //表單欄位人員
                                $formField = $stepRoles->form_field;
                            @endphp
                            @if ($hasFormField && $formField)
                                <div>
                                    <input type="hidden" value="{{ $formField }}" x-ref="specField" />
                                    <span>表單欄位指定<span x-text="specNameLabel"></span>：</span>
                                    <span x-text="specName" />
                                </div>
                            @else
                                @foreach ($nextStepUsers as $user)
                                    <div>{{ $user->name }}<span
                                            class="gray2">({{ $user->account_id }},{{ $user->person->department->dept_name }}
                                            {{ $user->person->post->post_name }})</span></div>
                                @endforeach
                            @endif
                        @endif
                        @if ($nextStepType === 'decision')
                            <div class="flex flex-col gap-1">
                                <div>請選擇下一節點</div>
                                @foreach ($nextStepSteps as $step)
                                    <label class="checkbox-wrapper">
                                        <input type="radio" name="nextStep" value="{{ $step->toStep->id }}"
                                            x-model="nextStep" required />
                                        <span class="text-sm">{{ $step->toStep->step_name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        @if ($nextStepType === 'end')
                            <div class="">流程結束</div>
                        @endif
                    </td>
                </tr>
                <!--處理意見-->
                <tr>
                    <td><b>處理意見</b></td>
                    <td>
                        <div class="flex gap-2 items-stretch">
                            <textarea name="comment" class="input w-full py-2 resize-none whitespace-pre-wrap break-words" rows="3"
                                x-model="approvalComment" x-init="resize($el)" @input="resize($el)"></textarea>
                        </div>
                    </td>
                </tr>
            @endif
        </table>
    </div>

    @if ($status == 3)
        <div class="flow_green bg-print"><span>已通過</span></div>
    @endif
    @if ($status == 4)
        <div class="flow_red bg-print"><span>已駁回</span></div>
    @endif


</div>
