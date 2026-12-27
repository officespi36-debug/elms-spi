<?php

namespace App\Services;

use App\Models\LibraryItem;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Textbooks whose authors allow anyone to share them, chosen for the subjects taught here.
 * An administrator adds one with a click: the file is fetched from its publisher and kept in the library.
 * The licence was read in each book itself; all of them ask to name the author, and most forbid selling.
 */
class OpenBooks
{
    /** subject => the name in the subjects table; size in MB, to show before it is fetched. */
    private const BOOKS = [
        'eloquent-javascript' => ['title' => 'Eloquent JavaScript', 'author' => 'Marijn Haverbeke', 'year' => 2024, 'subject' => 'Web Development', 'licence' => 'CC BY-NC 3.0', 'size' => 2.0, 'cover' => 'eloquent',
            'url' => 'https://eloquentjavascript.net/Eloquent_JavaScript.pdf', 'site' => 'https://eloquentjavascript.net',
            'about' => 'រៀនសរសេរកម្មវិធីជាមួយ JavaScript ពីដំបូង រហូតដល់គេហទំព័រ និង Node.js មានលំហាត់គ្រប់ជំពូក។'],
        'html5-notes' => ['title' => 'HTML5 Notes for Professionals', 'author' => 'GoalKicker.com', 'subject' => 'Web Development', 'licence' => 'CC BY-SA', 'size' => 1.4, 'cover' => 'html',
            'url' => 'https://books.goalkicker.com/HTML5Book/HTML5NotesForProfessionals.pdf', 'site' => 'https://books.goalkicker.com/HTML5Book',
            'about' => 'ឯកសារយោង HTML5 មានឧទាហរណ៍ខ្លីៗសម្រាប់ tag នីមួយៗ។'],
        'beej-c' => ['title' => "Beej's Guide to C Programming", 'author' => 'Brian "Beej Jorgensen" Hall', 'subject' => 'C Programming', 'licence' => 'CC BY-NC-ND 3.0', 'size' => 1.4,
            'url' => 'https://beej.us/guide/bgc/pdf/bgc_a4_c_1.pdf', 'site' => 'https://beej.us/guide/bgc',
            'about' => 'មគ្គុទ្ទេសក៍ភាសា C ពន្យល់សាមញ្ញ៖ អថេរ អនុគមន៍ pointer និងការគ្រប់គ្រង memory។'],
        'think-python' => ['title' => 'Think Python, 2nd Edition', 'author' => 'Allen B. Downey', 'year' => 2015, 'program' => 'Web Development', 'licence' => 'CC BY-NC 3.0', 'size' => 0.9,
            'url' => 'https://greenteapress.com/thinkpython2/thinkpython2.pdf', 'site' => 'https://greenteapress.com/wp/think-python-2e',
            'about' => 'ចាប់ផ្តើមរៀនសរសេរកម្មវិធី និងគិតដូចអ្នកវិទ្យាសាស្ត្រកុំព្យូទ័រ ដោយប្រើ Python។'],
        'sql-notes' => ['title' => 'SQL Notes for Professionals', 'author' => 'GoalKicker.com', 'subject' => 'Database Systems & SQL', 'licence' => 'CC BY-SA', 'size' => 1.6, 'cover' => 'sql',
            'url' => 'https://books.goalkicker.com/SQLBook/SQLNotesForProfessionals.pdf', 'site' => 'https://books.goalkicker.com/SQLBook',
            'about' => 'ឯកសារយោង SQL៖ SELECT, JOIN, GROUP BY និង index មានឧទាហរណ៍។'],
        'computer-networks' => ['title' => 'An Introduction to Computer Networks', 'author' => 'Peter L. Dordal', 'year' => 2023, 'subject' => 'Networking Fundamentals', 'licence' => 'CC BY-NC-ND', 'size' => 7.5,
            'url' => 'https://intronetworks.cs.luc.edu/current2/ComputerNetworks.pdf', 'site' => 'https://intronetworks.cs.luc.edu',
            'about' => 'សៀវភៅបណ្តាញកុំព្យូទ័រថ្នាក់សាកលវិទ្យាល័យ៖ Ethernet, IP, routing, TCP និងសុវត្ថិភាព។'],
        'open-data-structures' => ['title' => 'Open Data Structures (in Java)', 'author' => 'Pat Morin', 'subject' => 'Data Structures & Algorithms', 'licence' => 'CC BY', 'size' => 1.5,
            'url' => 'https://opendatastructures.org/ods-java.pdf', 'site' => 'https://opendatastructures.org',
            'about' => 'រចនាសម្ព័ន្ធទិន្នន័យ៖ list, hash table, tree, heap និង graph ព្រមទាំងកូដ Java។'],
        'hospitality-tourism' => ['title' => 'Introduction to Hospitality & Tourism', 'author' => 'Maureen Peters Gittelman', 'year' => 2024, 'subject' => 'Hospitality Management', 'licence' => 'CC BY-NC 4.0', 'size' => 2.5,
            'url' => 'https://soar.suny.edu/server/api/core/bitstreams/39414bdd-2e33-4627-b1eb-97297eeaac2b/content', 'site' => 'https://soar.suny.edu',
            'about' => 'មូលដ្ឋានវិស័យទេសចរណ៍ និងបដិសណ្ឋារកិច្ច៖ សណ្ឋាគារ ម្ហូបអាហារ ការធ្វើដំណើរ និងអាជីព។'],
        'academic-grammar' => ['title' => 'English Grammar for Academic Purposes', 'author' => 'Randal Thiessen', 'year' => 2025, 'subject' => 'English Grammar', 'licence' => 'CC BY-NC-ND 4.0', 'size' => 13.6,
            'url' => 'https://kpu.pressbooks.pub/academicgrammar/open/download?type=pdf', 'site' => 'https://kpu.pressbooks.pub/academicgrammar',
            'about' => 'វេយ្យាករណ៍អង់គ្លេសសម្រាប់ការសិក្សា កម្រិតមធ្យមខ្ពស់ មានលំហាត់អនុវត្ត។'],
        'writing-for-success' => ['title' => 'Writing for Success', 'author' => 'Saylor Academy', 'subject' => 'Academic Writing', 'licence' => 'CC BY-NC-SA 3.0', 'size' => 15.9,
            'url' => 'https://resources.saylor.org/wwwresources/archived/site/textbooks/Writing%20for%20Success.pdf', 'site' => 'https://resources.saylor.org',
            'about' => 'ការសរសេរភាសាអង់គ្លេស៖ ប្រយោគ កថាខណ្ឌ អត្ថបទ essay និងរបាយការណ៍ស្រាវជ្រាវ។'],
        'climate-smart-agriculture' => ['title' => 'Climate-Smart Agriculture Training Manual', 'author' => 'FAO', 'year' => 2018, 'subject' => 'Plant Science', 'licence' => 'CC BY-NC-SA 3.0 IGO', 'size' => 7.4, 'cover' => 'csa',
            'url' => 'https://www.fao.org/3/ca2189en/ca2189en.pdf', 'site' => 'https://www.fao.org',
            'about' => 'សៀវភៅបណ្តុះបណ្តាលរបស់ FAO អំពីកសិកម្មឆ្លាតវៃនឹងអាកាសធាតុ៖ ដំណាំ ដី ទឹក និងសត្វពាហនៈ។'],
        'soil-testing' => ['title' => 'Soil Testing Methods', 'author' => 'FAO', 'year' => 2020, 'subject' => 'Soil Studies & Nutrition', 'licence' => 'CC BY-NC-SA 3.0 IGO', 'size' => 21.9, 'cover' => 'soildoc',
            'url' => 'https://www.fao.org/3/ca2796en/ca2796en.pdf', 'site' => 'https://www.fao.org',
            'about' => 'វិធីពិនិត្យដីនៅចម្ការ ក្នុងកម្មវិធី Global Soil Doctors របស់ FAO មានរូបភាពបង្ហាញជាជំហានៗ។'],
        'community-development' => ['title' => 'Community Development Practice', 'author' => 'Mahbub Hasan', 'year' => 2022, 'subject' => 'Community Development', 'licence' => 'CC BY-NC-SA 4.0', 'size' => 6.7,
            'url' => 'https://ecampusontario.pressbooks.pub/app/uploads/sites/2841/2023/08/Community-Development-Practice-From-Canadian-and-Global-Perspectives-Aug-2023.pdf', 'site' => 'https://ecampusontario.pressbooks.pub',
            'about' => 'ការអនុវត្តការអភិវឌ្ឍសហគមន៍៖ ទ្រឹស្តី ការរៀបចំគម្រោង និងករណីសិក្សាពីប្រទេសផ្សេងៗ។'],
    ];

    /** @return list<array> the books, and whether each is in the library already */
    public static function all(): array
    {
        $kept = LibraryItem::whereIn('file_name', array_map(self::fileName(...), array_keys(self::BOOKS)))->pluck('file_name')->all();

        return collect(self::BOOKS)->map(fn (array $book, string $key) => [
            'key' => $key,
            'title' => $book['title'],
            'author' => $book['author'],
            'about' => $book['about'],
            'subject' => $book['subject'] ?? null,
            'licence' => $book['licence'],
            'site' => $book['site'],
            'size' => $book['size'],
            'cover' => isset($book['cover']) ? "/images/open-books/{$book['cover']}.jpg" : null,
            'added' => in_array(self::fileName($key), $kept, true),
        ])->values()->all();
    }

    public static function has(string $key): bool
    {
        return isset(self::BOOKS[$key]);
    }

    /** Fetches one book and puts it on the shelf. Adding it twice changes nothing. */
    public static function add(string $key, User $by): void
    {
        LibraryService::ready();
        $book = self::BOOKS[$key];
        $name = self::fileName($key);
        $lock = Cache::lock("open-book:{$key}", 110);
        abort_unless($lock->get(), 409, 'សៀវភៅនេះកំពុងត្រូវបានដាក់ចូល។ (This book is being added already.)');

        $path = tempnam(sys_get_temp_dir(), 'book');
        try {
            if (LibraryItem::where('file_name', $name)->exists()) {
                return;
            }
            // Cloudflare gives up after 100 seconds, so the download must end before that.
            $arrived = rescue(fn () => Http::withOptions(['sink' => $path])->withUserAgent('Mozilla/5.0 (compatible; LibraryFetcher/1.0)')
                ->connectTimeout(10)->timeout(75)->get($book['url'])->successful(), false);
            clearstatcache(true, $path);
            $whole = $arrived && filesize($path) <= LibraryService::MAX_FILE_KB * 1024 && file_get_contents($path, false, null, 0, 5) === '%PDF-';
            abort_unless($whole, 502, 'ទាញសៀវភៅពីអ្នកបោះពុម្ពមិនបាន។ សូមសាកម្តងទៀត។ (The publisher did not send the book. Please try again.)');

            // The subject also says which program it belongs to; every student may read it.
            $subject = Subject::where('name', $book['subject'] ?? $book['program'])->first();
            $cover = isset($book['cover']) ? public_path("images/open-books/{$book['cover']}.jpg") : null;
            LibraryService::save(null, [
                'title' => $book['title'],
                'author' => $book['author'],
                'description' => "{$book['about']}\n\nអាជ្ញាប័ណ្ណ៖ {$book['licence']} · {$book['site']}",
                'category' => 'book',
                'major_id' => $subject?->major_id,
                'subject_id' => isset($book['subject']) ? $subject?->id : null,
                'access' => LibraryService::EVERYONE,
                'year' => $book['year'] ?? null,
                'downloadable' => true,
                'published' => true,
            ], new UploadedFile($path, $name, 'application/pdf', null, true), $cover ? new UploadedFile($cover, 'cover.jpg', 'image/jpeg', null, true) : null, false, $by);
        } finally {
            @unlink($path);
            $lock->release();
        }
    }

    private static function fileName(string $key): string
    {
        return "{$key}.pdf";
    }
}
