@php
    extract($allData);
    extract($flow);
    $approvalIframe = request()->has('approvalIframe') && request()->get('approvalIframe') == 1;
    $isNowUser = (!$isCreate && $currentUsers && in_array(Auth::id(), $currentUsers->pluck('id')->toArray()))
@endphp
<x-app-layout :title="$title" bg="gray-bg">
    <div class="index">
        <form x-data="form()" class="h-full" autocomplete="off" @submit.prevent="submit($event)">
            <div class="form-body md:py-4 h-full {{$approvalIframe?'!p-0':''}}">
                <div class="flex flex-row justify-center h-full gap-4">
                    <div id="print-area" class="w-full md:w-[{{ $width ?? '800px' }}] print:w-[{{ $width ?? '800px' }}] relative bg-white/80 md:rounded-xl shadow-md border border-gray-300 {{$approvalIframe?'!border-0 !w-full !bg-[#eee]':''}}">
                        @if(!$approvalIframe)
                        <!--標題-->
                        <div id="form-title" class="form-title flex justify-center items-center py-2 px-4 bg-gray relative md:rounded-t-xl">
                            <span class="ft20">
                                @php
                                    $translationKey = "approval.{$title}";
                                    $translated = __($translationKey);
                                    echo $translated === $translationKey ? $title : $translated;
                                @endphp
                            </span>
                            <div class="absolute right-2 flex gap-2 no-print">
                                <input type="hidden" name="submitAction" :value="submitAction">
                                @if($isCreate || $isDraft)
                                    @if($havePermit)
                                    <button type="submit" class="btn btn-gray btn-md" name="action" value="save">暫存</button>
                                    <button type="submit" class="btn btn-accent btn-md" name="action" value="submit">{{ __('approval.提交') }}</button>
                                    @else
                                    <button type="button" class="btn btn-gray btn-md opacity-50">無權限申請</button>
                                    @endif
                                @endif
                                @if(!$isStart)
                                <button type="button" class="btn btn-primary btn-md rounded-full ft13 z-20" @click="window.print()">列印</button>
                                @endif
                                @if(!$isCreate && auth()->user()->hasRole('超級管理員'))
                                    <!-- <button type="button" class="btn btn-error btn-md">作廢</button> -->
                                @endif
                            </div>
                        </div>
                        @endif
                        <!--內容-->
                        <div id="form-content" class="overflow-y-auto flex-1 flex flex-col p-4 {{$approvalIframe?'':($isNowUser?'h-[calc(100%-96px)]':'h-[calc(100%-46px)]')}}">
                            
                            <!--無權限-->
                            @if(!$allData['havePermit'] && $isCreate)
                            <!-- <div class="flex flex-col items-center justify-center min-h-[300px] py-12">
                                <div class="text-4xl text-red-500 mb-4">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                </div>
                                <div class="text-xl font-bold mb-2">您沒有權限進行此操作</div>
                                <div class="text-gray-500 mb-4">如需申請權限，請聯絡資訊處。</div>
                                <a href="/" class="btn btn-primary">返回首頁</a>
                            </div> -->
                            @endif
                            <fieldset class="fieldset ft13 white-disabled">
                                {{ $slot }}
                            </fieldset>
                            <!--簽核-->
                            @if(!$approvalIframe)
                            <hr class="border-gray-300 mt-4">
                            <div class="pt-4">
                                @include('partials.flow')
                            </div>
                            @endif
                        </div>
                        @if(!$approvalIframe && $isNowUser )
                        <div id="form-bottom" class="h-[50px] flex items-center gap-2 px-2">
                            @if($currentStep=='START')
                            <button type="submit" value="submit" class="btn btn-md btn-accent rounded-full ft13" x-ref="submitBtn">提交</button>
                            @else
                                @if($isAddSign)
                                <button type="submit" value="add_approved" class="btn btn-md btn-accent rounded-full ft13" x-ref="submitBtn">同意</button>
                                <button type="submit" value="add_rejected" class="btn btn-md btn-error rounded-full ft13" x-ref="submitBtn">不同意</button>
                                <button type="button" value="add_sign" class="btn btn-md btn-purple rounded-full ft13" x-ref="submitBtn" disabled>加簽 (禁止多重加簽)</button>
                                @else
                                <button type="submit" value="approved" class="btn btn-md btn-accent rounded-full ft13" x-ref="submitBtn">核准</button>
                                <button type="submit" value="rejected" class="btn btn-md btn-error rounded-full ft13" x-ref="submitBtn">駁回</button>
                                <button type="submit" value="back" class="btn btn-md btn-gray rounded-full ft13" x-ref="submitBtn">退回</button>
                                <button type="submit" value="transfer" class="btn btn-md btn-warning rounded-full ft13" x-ref="submitBtn">轉他人處理</button>
                                <button type="submit" value="add_sign" class="btn btn-md btn-purple rounded-full ft13" x-ref="submitBtn">加簽</button>
                                @endif
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>
    <script>
        window.isCreate = @json($isCreate);
        window.isStart = @json($isStart);
        window.flow = @json($flow);
        window.mainData = @json($mainData ?? null);
        window.detailItems = @json($detailItems ?? []);
        window.options = @json($options ?? []);
        window.others = @json($others ?? []);
        window.canViewSupplier = @json($canViewSupplier ?? false);
        window.canEditSupplier = @json($canEditSupplier ?? false);
    </script>
    @if(isset($js))
        @vite("resources/js/{$js}.js")
    @endif
    @vite("resources/js/flowModal.js")
</x-app-layout>