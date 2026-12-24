<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     report_lifestory
 * @category    string
 * @copyright   2025 Datacurso
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activity'] = 'Atividade';
$string['altlogo'] = 'Logo Datacurso';
$string['calculatedweight'] = 'Peso calculado';
$string['clearselection'] = 'Limpar seleção';
$string['contributiontototal'] = 'Contribuição para o total do curso';
$string['course'] = 'Curso';
$string['coursetotal'] = 'Total do curso';
$string['error_ai_service'] = 'Erro no serviço de IA: {$a}';
$string['error_airequest'] = 'Erro ao comunicar-se com o serviço de IA: {$a}';
$string['error_airequest_unexpected'] = 'Não foi possível gerar o feedback da IA. Tente novamente mais tarde ou entre em contato com o administrador do site.';
$string['event:csvexported'] = 'CSV da história de vida exportado';
$string['event:feedbackgenerated'] = 'Feedback de IA da história de vida gerado';
$string['event:pdfexported'] = 'PDF da história de vida exportado';
$string['event:reportviewed'] = 'Relatório de história de vida visualizado';
$string['exportcsv'] = 'Exportar para CSV';
$string['exportpdf'] = 'Exportar para PDF';
$string['feedback'] = 'Feedback';
$string['feedbackfromai'] = 'Feedback da IA';
$string['feedbackgeneratedon'] = 'Feedback gerado em {$a}';
$string['generatefeedback'] = 'Gerar feedback com IA';
$string['generatingfeedback'] = 'Gerando feedback';
$string['grade'] = 'Nota';
$string['gradepercent'] = 'Nota (%)';
$string['lifestory'] = 'História de vida do estudante';
$string['lifestory:generateaifeedback'] = 'Gerar feedback com IA para os estudantes';
$string['lifestory:view'] = 'Ver relatório da história de vida';
$string['nocoursesavailable'] = 'Este estudante não possui inscrições em cursos disponíveis para exibir neste relatório.';
$string['nofeedbacktopdf'] = 'Gere o feedback da IA antes de exportar o PDF.';
$string['noreportdata'] = 'Nenhum dado de relatório disponível.';
$string['noresponse'] = 'Nenhuma resposta recebida.';
$string['pdfnocoursedata'] = 'Nenhum dado de notas está disponível para este curso.';
$string['percentage'] = 'Porcentagem';
$string['pluginname'] = 'História de vida do estudante IA';
$string['privacy:metadata:ai_provider'] = 'Os dados são enviados ao serviço de IA da Datacurso para gerar feedback baseado no histórico acadêmico do estudante.';
$string['privacy:metadata:ai_provider:courses'] = 'Histórico acadêmico estruturado usado na análise: nomes de cursos, seções e atividades, notas, intervalos e porcentagens, e textos de feedback dos professores com o nome do estudante mascarado por um marcador de posição. Os endereços de e-mail escritos na forma habitual (nome@dominio.terminacao) em qualquer um desses textos também são mascarados, assim como aqueles com os separadores entre colchetes, como “nome [at] dominio [dot] com”, ou com a palavra “arroba”, como “nome arroba dominio.com”; outras grafias disfarçadas e endereços sem terminação de domínio não são reconhecidos.';
$string['privacy:metadata:ai_provider:lang'] = 'O idioma do usuário que solicita a análise, adicionado pela camada do provedor de IA.';
$string['privacy:metadata:ai_provider:siteid'] = 'Um identificador persistente do site gerado aleatoriamente (UUID), adicionado pela camada do provedor de IA para distinguir o site Moodle. Ele não é derivado da URL do site nem de nenhum dado pessoal.';
$string['privacy:metadata:ai_provider:siteurl'] = 'O endereço web do site Moodle, adicionado pela camada do provedor de IA em cada solicitação.';
$string['privacy:metadata:ai_provider:studentname'] = 'Um marcador de posição genérico enviado no lugar do nome real do estudante. O nome real nunca sai do site e é restaurado localmente quando a resposta é exibida.';
$string['privacy:metadata:ai_provider:tenantid'] = 'O número do tenant do Workplace do usuário para quem a solicitação é feita. A conexão compartilhada da Datacurso (aiprovider_datacurso) o adiciona à solicitação; este plugin não o define.';
$string['privacy:metadata:ai_provider:userid'] = 'Um identificador pseudonimizado (hash HMAC com uma chave secreta mantida pelo site, a mesma usada por toda a suíte Datacurso) do usuário que solicita a análise. O ID real do usuário nunca é enviado. Nenhum identificador do estudante analisado é enviado.';
$string['privacy:metadata:report_lifestory_feedback'] = 'Armazena o feedback mais recente gerado por IA para cada estudante, para que possa ser exportado e consultado posteriormente.';
$string['privacy:metadata:report_lifestory_feedback:courseid'] = 'O filtro de curso com o qual o feedback foi gerado (0 significa todos os cursos).';
$string['privacy:metadata:report_lifestory_feedback:feedback'] = 'O texto do feedback gerado por IA.';
$string['privacy:metadata:report_lifestory_feedback:scope'] = 'Os cursos analisados pelo feedback e aqueles cujas notas ocultas ele incluiu, para que seja exibido apenas a usuários que podem ver as mesmas notas.';
$string['privacy:metadata:report_lifestory_feedback:studentid'] = 'O estudante ao qual o feedback se refere.';
$string['privacy:metadata:report_lifestory_feedback:timecreated'] = 'A data e hora em que o registro de feedback foi criado.';
$string['privacy:metadata:report_lifestory_feedback:timemodified'] = 'A data e hora da última modificação do registro de feedback.';
$string['privacy:metadata:report_lifestory_feedback:usermodified'] = 'O usuário que gerou o feedback.';
$string['range'] = 'Intervalo';
$string['regeneratefeedback'] = 'Regerar feedback com IA';
$string['searchbutton'] = 'Pesquisar';
$string['searchmorematches'] = 'Mais estudantes correspondem à sua pesquisa. Refine o texto para restringir os resultados.';
$string['searchnoresults'] = 'Nenhum estudante corresponde à sua pesquisa.';
$string['searchusers'] = 'Pesquisar usuários';
$string['section'] = 'Seção';
$string['selectuser'] = 'Por favor, selecione um usuário para ver sua história de vida';
$string['studentlabel'] = 'Estudante';
$string['total'] = 'Total';
$string['unexpected_ai_error'] = 'Erro inesperado no processamento da IA: {$a}';
