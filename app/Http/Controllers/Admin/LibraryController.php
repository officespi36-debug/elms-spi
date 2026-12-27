<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LibraryItem;
use App\Models\Subject;
use App\Services\CourseContentService;
use App\Services\LibraryService;
use App\Services\OpenBooks;
use App\Services\StoredFiles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as FileResponse;

/** The shelves of the Digital Library: books and documents for all students or for one program. */
class LibraryController extends Controller
{
    public function index(): Response
    {
        LibraryService::ready();

        return Inertia::render('Admin/Library/Index', [
            'items' => LibraryItem::latest('id')->get()->map(fn (LibraryItem $item) => $item->only([
                'id', 'title', 'title_kh', 'author', 'description', 'category', 'major_id', 'subject_id', 'access',
                'year', 'url', 'file_name', 'downloadable', 'published', 'downloads',
            ]) + [
                'format' => LibraryService::format($item->file_name, $item->url),
                'size' => $item->size_bytes ? CourseContentService::size($item->size_bytes) : null,
                'cover' => $item->cover_version ? "/admin/content/{$item->id}/cover?v={$item->cover_version}" : null,
            ]),
            'programs' => DB::table('majors')->orderBy('name')->get(['id', 'name', 'name_kh']),
            'subjects' => DB::table('subjects')->orderBy('name')->get(['id', 'name', 'name_kh', 'major_id']),
            'openBooks' => OpenBooks::all(),
            'types' => LibraryService::FILE_TYPES,
            'maxMb' => intdiv(LibraryService::MAX_FILE_KB, 1024),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, null);

        return back()->with('success', 'បានដាក់ចូលបណ្ណាល័យ។ (Added to the library.)');
    }

    /** Puts one of the free textbooks into the library. */
    public function openBook(Request $request, string $key): JsonResponse
    {
        abort_unless(OpenBooks::has($key), 404);
        OpenBooks::add($key, $request->user());

        return response()->json(['ok' => true]);
    }

    public function update(Request $request, LibraryItem $item): RedirectResponse
    {
        $this->save($request, $item);

        return back()->with('success', 'បានរក្សាទុក។ (Saved.)');
    }

    public function destroy(LibraryItem $item): RedirectResponse
    {
        LibraryService::remove($item);

        return back()->with('success', 'បានលុបចេញពីបណ្ណាល័យ។ (Removed from the library.)');
    }

    public function file(LibraryItem $item): FileResponse
    {
        abort_unless($item->file_name, 404);

        return StoredFiles::stream($item->fileSlot(), $item->file_name, true);
    }

    public function cover(LibraryItem $item): FileResponse
    {
        abort_unless($item->cover_version, 404);

        return StoredFiles::picture($item->coverSlot());
    }

    private function save(Request $request, ?LibraryItem $item): void
    {
        $linked = $request->input('source') === 'link';
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_kh' => ['nullable', 'string', 'max:200'],
            'author' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(LibraryService::CATEGORIES)],
            'major_id' => ['nullable', 'required_if:access,'.LibraryService::PROGRAM, 'integer', 'exists:majors,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'access' => ['required', Rule::in([LibraryService::EVERYONE, LibraryService::PROGRAM])],
            'year' => ['nullable', 'integer', 'between:1000,'.(now()->year + 1)],
            'downloadable' => ['required', 'boolean'],
            'published' => ['required', 'boolean'],
            'source' => ['required', Rule::in(['file', 'link'])],
            'url' => ['exclude_unless:source,link', 'required', 'url:http,https', 'max:500'],
            'file' => ['exclude_unless:source,file', $item?->file_name ? 'nullable' : 'required', 'file',
                'max:'.LibraryService::MAX_FILE_KB, 'extensions:'.implode(',', LibraryService::FILE_TYPES)],
            'cover' => ['nullable', 'file', 'max:'.LibraryService::MAX_COVER_KB],
            'without_cover' => ['boolean'],
        ], [
            'title.required' => 'សូមសរសេរចំណងជើង។ (Write a title.)',
            'major_id.required_if' => 'សូមជ្រើសរើសជំនាញដែលអាចអាន។ (Choose the program that may read it.)',
            'year.between' => 'ឆ្នាំមិនត្រឹមត្រូវ។ (This year is not valid.)',
            'url.required' => 'សូមដាក់តំណ។ (Give the link.)',
            'url.url' => 'តំណត្រូវចាប់ផ្តើមដោយ https://។ (The link must start with https://.)',
            'file.required' => 'សូមជ្រើសរើសឯកសារ។ (Choose a file.)',
            'file.uploaded' => 'ផ្ញើឯកសារមិនបាន។ សូមសាកម្តងទៀត។ (The file did not arrive. Please try again.)',
            'file.max' => 'ឯកសារធំជាង 40 MB។ សូមប្រើតំណជំនួស។ (The file is larger than 40 MB. Use a link instead.)',
            'file.extensions' => 'ប្រភេទឯកសារនេះមិនទទួលទេ។ (This type of file is not accepted.)',
            'cover.max' => 'រូបក្របធំជាង 2 MB។ (The cover is larger than 2 MB.)',
        ]);
        if ($request->file('cover') && ! StoredFiles::imageType($request->file('cover'))) {
            throw ValidationException::withMessages(['cover' => 'រូបក្របត្រូវជា JPG, PNG ឬ WebP។ (The cover must be a JPG, PNG or WebP picture.)']);
        }

        // Only these open in the page; any other file would be of no use to a student who may not download it.
        $name = $linked ? null : ($request->file('file')?->getClientOriginalName() ?? $item?->file_name);
        if ($name && ! $data['downloadable'] && ! in_array(LibraryService::format($name), ['pdf', 'image'], true)) {
            throw ValidationException::withMessages(['downloadable' => 'មានតែ PDF និងរូបភាពទេដែលអាចអានក្នុងទំព័រ។ ឯកសារនេះត្រូវអនុញ្ញាតឲ្យទាញយក។ (Only PDFs and pictures can be read on the page. This file must be downloadable.)']);
        }

        // A subject belongs to one program, so the two cannot disagree.
        if ($program = isset($data['subject_id']) ? Subject::whereKey($data['subject_id'])->value('major_id') : null) {
            $data['major_id'] ??= $program;
            if ((int) $data['major_id'] !== (int) $program) {
                throw ValidationException::withMessages(['subject_id' => 'មុខវិជ្ជានេះមិនស្ថិតក្នុងជំនាញដែលបានជ្រើសទេ។ (This subject is not part of the chosen program.)']);
            }
        }

        LibraryService::save(
            $item,
            array_diff_key($data, array_flip(['source', 'file', 'cover', 'without_cover'])) + ($linked ? [] : ['url' => null]),
            $linked ? null : $request->file('file'),
            $request->file('cover'),
            $request->boolean('without_cover'),
            $request->user(),
        );
    }
}
