<div class="rounded-xl overflow-hidden border border-gray-300 border-collapse mt-4 " style="max-height: 90dvh;">
    <article class="overflow-auto" style="max-height: 90dvh;">
        <table class="w-full text-sm text-left rtl:text-right text-gray-500 dark:text-gray-400">
            <tbody class="bg-white divide-y divide-gray-200 ">
                <tr>
                    <td scope="row" class="w-36 px-6 py-2 font-medium text-gray-900 whitespace-nowrap bg-gray-50 dark:text-white dark:bg-gray-800">主旨</td>
                    <td class="px-6 py-2">{{ $board->title }}</td>
                </tr>
                <tr>
                    <td scope="row" class="w-36 px-6 py-2 font-medium text-gray-900 whitespace-nowrap bg-gray-50 dark:text-white dark:bg-gray-800">內容</td>
                    <td class="px-6 py-2"><pre class="whitespace-pre-wrap">{!! nl2br($board->content) !!}</pre></td>
                </tr>
                <tr>
                    <td scope="row" class="w-36 px-6 py-2 font-medium text-gray-900 whitespace-nowrap bg-gray-50 dark:text-white dark:bg-gray-800">附件</td>
                    <td class="px-6 py-2">@if($board->attach)<a class="hover:underline" href="{{ $link }}" target="_blank"><i class="fa-solid fa-file"></i> <span>{{ basename($board->attach) }}</span></a>@else無@endif</td>
                </tr>
                <tr>
                    <td scope="row" class="w-36 px-6 py-2 font-medium text-gray-900 whitespace-nowrap bg-gray-50 dark:text-white dark:bg-gray-800">建檔人員</td>
                    <td class="px-6 py-2">{{ $board->creater_name }}</td>
                </tr>
                <tr>
                    <td scope="row" class="w-36 px-6 py-2 font-medium text-gray-900 whitespace-nowrap bg-gray-50 dark:text-white dark:bg-gray-800">建檔時間</td>
                    <td class="px-6 py-2">{{ $board->create_at }}</td>
                </tr>
            </tbody>
        </table>
    </article>
</div>
