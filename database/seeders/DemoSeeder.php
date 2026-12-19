<?php

namespace Database\Seeders;

use App\Actions\SaveQuestion;
use App\Enums\QuestionStatus;
use App\Enums\UserRole;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Contas com senha conhecida e questões autorais de exemplo. Nunca usar em produção. */
class DemoSeeder extends Seeder
{
    public function run(SaveQuestion $saveQuestion): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('O DemoSeeder cria contas com senha conhecida e não roda em produção.');
        }

        $this->call(DatabaseSeeder::class);

        $admin = $this->account('Administrador', 'admin@example.com', UserRole::Admin);
        $student = $this->account('Estudante', 'aluno@example.com', UserRole::User);

        foreach ($this->questions() as $data) {
            $this->question($saveQuestion, $admin, QuestionStatus::Published, $data);
        }

        $this->question($saveQuestion, $student, QuestionStatus::Pending, [
            'Matemática', 'easy', 'Quanto é 15% de 200?', ['15', '20', '30', '35'], 2, '0,15 × 200 = 30.',
        ]);
    }

    private function account(string $name, string $email, UserRole $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill(['name' => $name, 'password' => 'password', 'role' => $role])->save();

        return $user;
    }

    /** @param  array{string, string, string, list<string>, int, string}  $data */
    private function question(SaveQuestion $saveQuestion, User $author, QuestionStatus $status, array $data): void
    {
        [$subject, $difficulty, $statement, $alternatives, $correct, $explanation] = $data;

        if (Question::where('statement', $statement)->exists()) {
            return;
        }

        $question = new Question;
        $question->user_id = $author->id;
        $question->status = $status;

        $saveQuestion->handle($question, [
            'subject_id' => Subject::where('name', $subject)->value('id'),
            'difficulty' => $difficulty,
            'statement' => $statement,
            'explanation' => $explanation,
            'alternatives' => array_map(fn (string $text) => ['text' => $text], $alternatives),
            'correct' => $correct,
        ]);
    }

    /** @return list<array{string, string, string, list<string>, int, string}> */
    private function questions(): array
    {
        return [
            ['Direito Constitucional', 'easy', 'De acordo com o art. 1º da Constituição Federal de 1988, assinale a alternativa que apresenta um fundamento da República Federativa do Brasil.', ['Garantir o desenvolvimento nacional', 'A dignidade da pessoa humana', 'A independência nacional', 'A defesa da paz', 'O repúdio ao terrorismo'], 1, 'Os fundamentos estão no art. 1º: soberania, cidadania, dignidade da pessoa humana, valores sociais do trabalho e da livre iniciativa e pluralismo político. Garantir o desenvolvimento nacional é objetivo (art. 3º); as demais são princípios das relações internacionais (art. 4º).'],
            ['Direito Constitucional', 'medium', 'Qual é o remédio constitucional adequado para proteger a liberdade de locomoção ameaçada por ilegalidade ou abuso de poder?', ['Mandado de segurança', 'Habeas data', 'Habeas corpus', 'Mandado de injunção', 'Ação popular'], 2, 'Art. 5º, LXVIII, da CF: concede-se habeas corpus sempre que alguém sofrer ou se achar ameaçado de sofrer violência ou coação em sua liberdade de locomoção.'],
            ['Direito Administrativo', 'easy', 'Assinale a alternativa que lista os princípios expressos no caput do art. 37 da Constituição Federal.', ['Legalidade, impessoalidade, moralidade, publicidade e eficiência', 'Legalidade, razoabilidade, moralidade, publicidade e economicidade', 'Legitimidade, impessoalidade, motivação, publicidade e eficiência', 'Legalidade, isonomia, moralidade, proporcionalidade e eficiência'], 0, 'O mnemônico LIMPE resume os cinco princípios expressos. A eficiência foi incluída pela Emenda Constitucional nº 19/1998.'],
            ['Direito Administrativo', 'medium', 'Julgue o item: a Administração pode anular seus próprios atos quando eivados de vícios que os tornem ilegais.', ['Certo', 'Errado'], 0, 'É o princípio da autotutela, consolidado na Súmula 473 do STF. Atos ilegais são anulados; atos válidos, mas inconvenientes ou inoportunos, são revogados.'],
            ['Direito Penal', 'medium', 'Segundo o Código Penal, considera-se praticado o crime:', ['No momento do resultado', 'No momento da ação ou omissão, ainda que outro seja o momento do resultado', 'No momento da prisão em flagrante', 'No momento do recebimento da denúncia'], 1, 'O art. 4º do Código Penal adota a teoria da atividade para o tempo do crime.'],
            ['Língua Portuguesa', 'easy', 'Assinale a alternativa em que a concordância verbal está correta.', ['Fazem dois anos que ele viajou.', 'Haviam muitas pessoas na sala.', 'Faz dois anos que ele viajou.', 'Houveram vários problemas.'], 2, 'Os verbos "fazer" (tempo decorrido) e "haver" (no sentido de existir) são impessoais e ficam na terceira pessoa do singular.'],
            ['Língua Portuguesa', 'medium', 'Em qual alternativa o uso da crase está correto?', ['Ele foi à pé para casa.', 'Começou à chover cedo.', 'Entreguei o documento à diretora.', 'Escreveu à ele ontem.'], 2, 'Há fusão da preposição exigida por "entregar" com o artigo de "a diretora". Não há crase antes de palavra masculina, verbo ou pronome pessoal.'],
            ['Raciocínio Lógico', 'medium', 'A negação da proposição "Se estudo, então passo" é:', ['Se não estudo, então não passo', 'Estudo e não passo', 'Não estudo ou passo', 'Não estudo e não passo'], 1, 'A negação de "se P, então Q" é "P e não Q": mantém-se a primeira parte e nega-se a segunda.'],
            ['Raciocínio Lógico', 'hard', 'Qual é o próximo número da sequência 2, 6, 12, 20, 30, ...?', ['36', '40', '42', '44'], 2, 'Os termos são n × (n + 1): 1×2, 2×3, 3×4, 4×5, 5×6. O próximo é 6×7 = 42.'],
            ['Matemática', 'easy', 'Um produto de R$ 80,00 teve desconto de 25%. Qual é o novo preço?', ['R$ 55,00', 'R$ 60,00', 'R$ 65,00', 'R$ 70,00'], 1, '25% de 80 é 20, e 80 − 20 = 60.'],
            ['Informática', 'easy', 'Qual protocolo é usado para acessar páginas web com comunicação criptografada?', ['HTTP', 'FTP', 'HTTPS', 'SMTP'], 2, 'O HTTPS é o HTTP sobre TLS, que criptografa a comunicação entre navegador e servidor.'],
            ['Informática', 'medium', 'Julgue o item: um ransomware é um programa malicioso que bloqueia o acesso aos dados da vítima e exige pagamento para liberá-los.', ['Certo', 'Errado'], 0, 'O nome vem de "ransom" (resgate). Manter backups fora da rede é uma das principais formas de se proteger.'],
        ];
    }
}
