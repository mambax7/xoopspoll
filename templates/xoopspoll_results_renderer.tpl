<div class='center' style='margin: 3px auto;'>
    <table class='floatcenter1' style='margin: 1px auto;'>
        <thead>
        <tr>
            <th dir='auto' colspan='2'><{$poll.question}></th>
        </tr>
        </thead>
        <tr>
            <td class='head' dir='auto' colspan='2'><{$poll.description}></td>
        </tr>
        <tr>
            <td class='head italic x-small' style='text-align: end;' colspan='2'><{$poll.end_text}></td>
        </tr>
        <{if '' != $visible_msg|default:''}>
            <tr>
                <td class='even center bold' colspan='2'><{$visible_msg}></td>
            </tr>
        <{else}>
            <{foreach item=option from=$poll.options|default:null}>
            <tr>
                <td class='even width40 pad5' dir='auto' style='text-align: start;'><{$option.text}></td>
                <td class='odd' style='text-align: start;'><{$option.image}> <{$option.percent}></td>
            </tr>
            <{/foreach}>
            <{if !empty($disp_votes)}>
            <tr>
                <td class='foot pad10' style='text-align: end;'><{$poll.totalVotes}></td>
                <td class='foot pad10' style='text-align: start;'><{$poll.totalVoters}></td>
            </tr>
            <tr class='foot positop bottom'>
                <td colspan='2'><{$poll.vote}></td>
            </tr>
            <{/if}>
        <{/if}>
        <{*    <tr><td class='even' colspan='2'><input type='button' value='<{$smarty.const._BACK}>' onclick='javascript:history.go(-1)'></td></tr> *}>
        <{if !empty($back_link)}>
            <tr>
                <td class='even' colspan='2'><a href='<{$back_link}>'><img class='alignmiddle' src='<{$back_link_icon}>'
                                                                           alt='<{$back_text}>'
                                                                           title='<{$back_text}>'> <{$back_text}></a>
                </td>
            </tr>
        <{/if}>
    </table>
</div>
