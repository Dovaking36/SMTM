<form method="POST" action="{{ $formAction }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    @csrf
    @if (isset($article))
        @method('PATCH')
    @endif

    <div class="space-y-6 p-5 sm:p-7">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Статья</h2>
            <p class="mt-1 text-sm text-slate-500">Поля со звёздочкой обязательны для заполнения.</p>
        </div>

        <div>
            <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">Заголовок <span class="text-rose-600">*</span></label>
            <input id="title" name="title" value="{{ old('title', $article->title ?? '') }}" required maxlength="255" placeholder="Например, Как подключиться к Wi-Fi" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="category_id" class="mb-1.5 block text-sm font-medium text-slate-700">Категория</label>
                <select id="category_id" name="category_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                    <option value="">Без категории</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $article->category_id ?? null) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end">
                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-600">
                    <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $article->is_public ?? false)) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Публичная статья — видна всем пользователям компании
                </label>
            </div>
        </div>

        <div>
            <label for="content" class="mb-1.5 block text-sm font-medium text-slate-700">Содержание <span class="text-rose-600">*</span></label>
            <textarea id="content" name="content" required rows="10" placeholder="Текст инструкции..." class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">{{ old('content', $article->content ?? '') }}</textarea>
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-7">
        <a href="{{ $backUrl }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Отмена
        </a>
        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Сохранить
        </button>
    </div>
</form>
