// The workspaces of SPILMS AI: what each is for, its icon, and questions to start with.
import type { Component } from 'vue'
import { BookOpen, BrainCircuit, Calculator, CodeXml, FileText, FlaskConical, GraduationCap, Languages, MessageCircle, PenLine, Rocket, Sparkles, Zap } from 'lucide-vue-next'
import { t } from '@/Components/Student/Lab/work'
import type { Mode } from './chat'

export interface Workspace { key: Mode; icon: Component; image: string; name: string; about: string; ask: string; examples: string[] }

export const workspaces = (): Workspace[] => [
  { key: 'general', icon: MessageCircle, image: 'discussion', name: t('AI ទូទៅ', 'General AI'), about: t('សួរអ្វីក៏បាន គ្រប់ប្រធានបទ', 'Ask anything, on any subject'), ask: t('សួរ SPILMS AI អ្វីក៏បាន…', 'Ask SPILMS AI anything…'),
    examples: [t('ពន្យល់ពីការប្រែប្រួលអាកាសធាតុ ឲ្យងាយយល់', 'Explain climate change simply'), t('របៀបរៀនឲ្យចាំបានយូរ', 'How to remember what I study'), t('ប្រវត្តិប្រាសាទអង្គរវត្តដោយសង្ខេប', 'A short history of Angkor Wat')] },
  { key: 'tutor', icon: GraduationCap, image: 'lesson', name: t('គ្រូជំនួយ AI', 'AI Tutor'), about: t('រៀនពីមេរៀនរបស់អ្នក ជាជំហានៗ', 'Learn from your own lessons, step by step'), ask: t('សួរអំពីមេរៀនរបស់អ្នក…', 'Ask about your lessons…'), examples: [] },
  { key: 'code', icon: CodeXml, image: 'code', name: t('AI សរសេរកូដ', 'Coding AI'), about: t('សរសេរ ពន្យល់ និងរកកំហុសកូដ', 'Write, explain and fix code'), ask: t('សរសេរ ឬបិទភ្ជាប់កូដរបស់អ្នក…', 'Describe or paste your code…'),
    examples: [t('សរសេរ Laravel route និង controller សម្រាប់បញ្ជីសិស្ស', 'Write a Laravel route and controller for a student list'), t('ពន្យល់ SQL JOIN ជាមួយឧទាហរណ៍', 'Explain SQL JOIN with an example'), t('Python: អានឯកសារ CSV ហើយគណនាមធ្យមភាគ', 'Python: read a CSV file and compute the average')] },
  { key: 'research', icon: BookOpen, image: 'research', name: t('AI ស្រាវជ្រាវ', 'Research AI'), about: t('រៀបចំការស្រាវជ្រាវ វិធីសាស្ត្រ និងការយោង', 'Plan research, methods and citations'), ask: t('ប្រធានបទស្រាវជ្រាវរបស់អ្នក…', 'Your research topic…'),
    examples: [t('ជួយរៀបចំសំណួរស្រាវជ្រាវអំពីដំណាំស្រូវ', 'Help me frame research questions on rice farming'), t('ភាពខុសគ្នារវាងការស្រាវជ្រាវបរិមាណ និងគុណភាព', 'Quantitative versus qualitative research'), t('របៀបសរសេរការយោងតាម APA', 'How to cite in APA style')] },
  { key: 'document', icon: FileText, image: 'document', name: t('AI ឯកសារ', 'Document AI'), about: t('ផ្ទុក PDF, Word, Excel ហើយសួរ', 'Upload a PDF, Word or Excel file and ask'), ask: t('សួរអំពីឯកសាររបស់អ្នក…', 'Ask about your document…'),
    examples: [t('សង្ខេបឯកសារនេះជា ៥ ចំណុច', 'Summarise this document in 5 points'), t('ធ្វើកំណត់ត្រាសម្រាប់រៀនប្រឡង', 'Make study notes for the exam'), t('តើឯកសារនេះនិយាយអំពីអ្វី?', 'What is this document about?')] },
  { key: 'math', icon: Calculator, image: 'math', name: t('AI គណិតវិទ្យា', 'Math AI'), about: t('គណនា និងពន្យល់ដំណោះស្រាយជាជំហាន', 'Solve and explain step by step'), ask: t('សរសេរលំហាត់របស់អ្នក…', 'Write your problem…'),
    examples: [t('ដោះស្រាយ 2x + 5 = 17', 'Solve 2x + 5 = 17'), t('គណនាមធ្យមភាគ និងគម្លាតស្តង់ដារ 4, 8, 6, 10', 'Mean and standard deviation of 4, 8, 6, 10'), t('ការប្រាក់សមាសនៃ 1000$ ក្នុង 5% រយៈពេល 3 ឆ្នាំ', 'Compound interest on $1000 at 5% for 3 years')] },
  { key: 'translate', icon: Languages, image: 'english', name: t('បកប្រែ', 'Translation'), about: t('បកប្រែខ្មែរ ⇄ អង់គ្លេស', 'Khmer ⇄ English'), ask: t('សរសេរអត្ថបទដែលចង់បកប្រែ…', 'Write the text to translate…'),
    examples: [t('បកប្រែជាអង់គ្លេស៖ ខ្ញុំចង់ចុះឈ្មោះចូលរៀនវគ្គនេះ', 'Translate to Khmer: I would like to enrol in this course'), t('បកប្រែជាខ្មែរ៖ Sustainable agriculture protects the soil', 'Translate to English: កសិកម្មប្រកបដោយនិរន្តរភាព'), t('ពាក្យ "hospitality" ភាសាខ្មែរថាអ្វី?', 'What is "សេវាកម្មស្វាគមន៍" in English?')] },
  { key: 'writing', icon: PenLine, image: 'pen', name: t('AI សរសេរ', 'Writing AI'), about: t('របាយការណ៍ សារណា លិខិត', 'Reports, theses and letters'), ask: t('តើអ្នកចង់សរសេរអ្វី?', 'What do you want to write?'),
    examples: [t('រៀបចំគ្រោងរបាយការណ៍កម្មសិក្សា', 'Outline an internship report'), t('កែលម្អកថាខណ្ឌនេះឲ្យច្បាស់ជាងមុន', 'Improve this paragraph'), t('សរសេរលិខិតសុំច្បាប់ឈប់សម្រាក', 'Write a letter asking for leave')] },
  { key: 'lab', icon: FlaskConical, image: 'lab', name: t('ជំនួយការមន្ទីរពិសោធន៍', 'Lab Assistant'), about: t('ជួយប្រើ Terminal Lab និងឧបករណ៍អនុវត្ត', 'Help with Terminal Lab and the practice tools'), ask: t('សួរអំពីមន្ទីរពិសោធន៍…', 'Ask about a lab…'),
    examples: [t('ពាក្យបញ្ជា ping និង traceroute ខុសគ្នាដូចម្តេច?', 'How do ping and traceroute differ?'), t('ចាប់ផ្តើម Terminal Lab ដំបូងយ៉ាងដូចម្តេច?', 'How do I start my first Terminal Lab?'), t('ពន្យល់ពាក្យបញ្ជា ls -la', 'Explain the command ls -la')] },
]

export type ModelKey = 'auto' | 'standard' | 'khmer' | 'code' | 'plus' | 'gemini'
export interface AiModel { key: ModelKey; icon: Component; image: string; name: string; engine: string; note: string; resting?: boolean }

// The E-LMS AI models: each runs on an open model that was tried in Khmer and with code before it was put here.
// Google's is listed when the school has a key for it. With the school's allowance used up it answers for the others too.
export const models = (google = false, spent = false): AiModel[] => (([
  { key: 'auto', icon: Sparkles, image: 'ai', name: 'E-LMS AI Auto', engine: t('ជ្រើសដោយស្វ័យប្រវត្តិ', 'Picks for you'), note: google ? t('ល្អសម្រាប់គ្រប់សំណួរ ហើយប្តូរទៅ AI បម្រុងដោយខ្លួនឯង', 'Good for every question, and changes to the backup AI by itself') : t('ល្អសម្រាប់គ្រប់សំណួរ និងសន្សំចំនួន AI របស់សាលា', 'Good for every question and easy on the school’s AI allowance') },
  { key: 'standard', icon: BrainCircuit, image: 'chip', name: 'E-LMS AI Standard', engine: 'Gemma 4 · 26B', note: t('គ្រប់ប្រធានបទ ឯកសារ និងរូបភាព', 'Any subject, documents and pictures') },
  { key: 'khmer', icon: Languages, image: 'english', name: 'E-LMS AI Khmer', engine: 'SEA-LION v4 · 27B', note: t('ភាសាខ្មែរធម្មជាតិ និងលឿន', 'Natural Khmer, fast') },
  { key: 'code', icon: CodeXml, image: 'code', name: 'E-LMS AI Code', engine: 'Qwen 2.5 Coder · 32B', note: t('សរសេរ និងកែកូដ (ពន្យល់ជាអង់គ្លេសល្អជាង)', 'Writes and fixes code (explains best in English)') },
  { key: 'plus', icon: Rocket, image: 'target', name: 'E-LMS AI Plus', engine: 'Llama 4 Scout · 17B×16', note: t('ចម្លើយលម្អិត ខ្មែរ និងអង់គ្លេស', 'Detailed answers, Khmer and English') },
  { key: 'gemini', icon: Zap, image: 'bolt', name: 'E-LMS AI Gemini', engine: 'Gemini 3.1 · Flash-Lite', note: t('លឿន ខ្មែរល្អ មើលរូបភាព និងសរសេរកូដ', 'Fast, good Khmer, reads pictures and writes code') },
] as AiModel[]).filter(row => google || row.key !== 'gemini').map(row => (spent && !['auto', 'gemini'].includes(row.key)
  ? { ...row, resting: true, note: google ? t('សម្រាកដល់ម៉ោង ៧ ព្រឹក · Gemini ឆ្លើយជំនួស', 'Back at 7 in the morning · Gemini answers for it') : t('សម្រាកដល់ម៉ោង ៧ ព្រឹក', 'Back at 7 in the morning') }
  : row)))
