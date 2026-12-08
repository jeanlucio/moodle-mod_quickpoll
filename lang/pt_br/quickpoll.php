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
 * Brazilian Portuguese language strings for mod_quickpoll.
 *
 * @package    mod_quickpoll
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additionalresponses'] = '+{$a} a mais';
$string['allowmultiple'] = 'Permitir múltiplas escolhas por pergunta';
$string['allowmultiple_help'] = 'Quando ativado, o estudante pode selecionar mais de uma opção por pergunta.';
$string['anonymous'] = 'Votação anônima';
$string['anonymous_help'] = 'Quando ativado, o estudante pode ocultar sua identidade dos colegas em cada resposta. Só vale quando a enquete mostra aos estudantes quem votou. Os professores continuam vendo quem votou, e o ID do usuário é sempre armazenado para evitar votos duplicados.';
$string['anonymousdisabled'] = 'Desabilitado — todas as respostas são sempre identificadas';
$string['anonymousoptin'] = 'Opt-in — o estudante pode escolher ficar anônimo';
$string['anonymousvote'] = 'Voto anônimo';
$string['answered'] = 'Respondida';
$string['answeredby'] = 'Respondida por {$a} estudantes';
$string['answersnow'] = '{$a} respostas até agora';
$string['cachedef_pollcounts'] = 'Contagem de votos de cada enquete';
$string['closingon'] = 'Encerra em {$a}';
$string['errornoquestions'] = 'Você deve adicionar pelo menos uma pergunta antes de salvar.';
$string['errorperiod'] = 'O período de votação encerrou ou ainda não começou.';
$string['errorvotebusy'] = 'Seu voto anterior ainda está sendo registrado; tente novamente em instantes.';
$string['errorvoteduplicate'] = 'Você já votou nesta enquete.';
$string['live'] = 'Ao vivo';
$string['maxgrade'] = 'Nota por responder';
$string['maxgrade_help'] = 'O estudante recebe esta nota automaticamente ao enviar todas as respostas. Defina 0 para desabilitar a avaliação.';
$string['modulename'] = 'Enquete Rápida';
$string['modulename_help'] = 'A atividade Enquete Rápida permite ao professor criar uma ou mais perguntas com opções predefinidas. Os estudantes votam diretamente na página do curso e veem os resultados em tempo real, de forma semelhante às enquetes do WhatsApp.';
$string['modulenameplural'] = 'Enquetes Rápidas';
$string['noanswersyet'] = 'Nenhuma resposta ainda.';
$string['openingon'] = 'Abre em {$a}';
$string['optionanonymous'] = 'Ocultar minha identidade dos colegas (o professor continua vendo)';
$string['pluginadministration'] = 'Administração da Enquete Rápida';
$string['pluginname'] = 'Enquete Rápida';
$string['pointsbadge'] = '{$a} pontos';
$string['pollclosed'] = 'Esta enquete está encerrada.';
$string['pollnotopen'] = 'Esta enquete ainda não está aberta.';
$string['privacy:metadata:quickpoll_answers'] = 'Registra cada voto enviado pelo estudante, incluindo se o estudante escolheu ser anônimo.';
$string['privacy:metadata:quickpoll_answers:anonymous'] = 'Se o estudante solicitou anonimato para esta resposta.';
$string['privacy:metadata:quickpoll_answers:optionid'] = 'A opção escolhida pelo estudante.';
$string['privacy:metadata:quickpoll_answers:pollid'] = 'A enquete a qual esta resposta pertence.';
$string['privacy:metadata:quickpoll_answers:questionid'] = 'A pergunta à qual esta resposta se refere.';
$string['privacy:metadata:quickpoll_answers:timecreated'] = 'O momento em que a resposta foi enviada.';
$string['privacy:metadata:quickpoll_answers:userid'] = 'O usuário que enviou a resposta.';
$string['questionlabel'] = 'Pergunta {$a}';
$string['questionsheader'] = 'Perguntas';
$string['quickpoll:addinstance'] = 'Adicionar uma atividade Enquete Rápida';
$string['quickpoll:manage'] = 'Gerenciar atividades Enquete Rápida';
$string['quickpoll:viewanonymousresults'] = 'Ver a identidade por trás dos votos anônimos';
$string['quickpoll:viewrespondents'] = 'Ver quem votou em cada opção';
$string['quickpoll:viewresults'] = 'Ver resultados da enquete';
$string['quickpoll:vote'] = 'Enviar um voto';
$string['resetquickpolluserdata'] = 'Excluir todas as respostas dos estudantes';
$string['respondentsvisiblenotice'] = 'Seus colegas verão seu nome junto do seu voto.';
$string['resultshiddenuntilclose'] = 'Os resultados serão exibidos após o encerramento da enquete.';
$string['resultshiddenuntilvote'] = 'Os resultados serão exibidos após você votar.';
$string['showrespondents'] = 'Mostrar aos estudantes quem votou';
$string['showrespondents_help'] = 'Quando ativado, os estudantes que podem ver os resultados também veem o nome e a foto de quem votou em cada opção. Quando desativado, veem só o número de votos. Os professores sempre veem quem votou. Deixe desativado em enquetes sobre temas pessoais ou sensíveis.';
$string['showresults'] = 'Exibir resultados';
$string['showresults_afterclose'] = 'Após o encerramento da enquete';
$string['showresults_aftervote'] = 'Após o estudante votar';
$string['showresults_always'] = 'Sempre';
$string['showresults_help'] = 'Controla quando os estudantes podem ver os resultados agregados.';
$string['timeclose'] = 'Data de encerramento';
$string['timeclose_help'] = 'Data e hora após as quais a votação não é mais aceita. Deixe em 0 para manter a enquete aberta indefinidamente.';
$string['timeopen'] = 'Data de abertura';
$string['timeopen_help'] = 'Data e hora a partir das quais os estudantes podem votar. Deixe em 0 para abrir imediatamente.';
$string['votesubmitted'] = 'Seu voto foi registrado.';
$string['votingperiod'] = 'Período de votação';
