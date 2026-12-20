# Turns an audit report into the email's subject and HTML, filling the slots of the compiled template in $template.
def severities: ["critical", "high", "medium", "low"];
def colour: {critical: "#FF7BDA", high: "#FF925A", medium: "#E5F2B4", low: "#A7C2C7"}[.];
def font: "font-family: Aeonik, Helvetica, Arial, sans-serif;";
def day($format): try (strptime("%Y-%m-%d") | strftime($format)) catch .;
def fill($slot; $value): split("%%\($slot)%%") | join($value);
def counted($one; $many): if . == 1 then "1 \($one)" else "\(.) \($many)" end;

def pill:
  "<span style=\"display: inline-block; background-color: \(colour); color: #000000; border-radius: 9999px; padding: 3px 12px; font-size: 12px; line-height: 18px; font-weight: 500;\">\(ascii_upcase[0:1] + .[1:])</span>";

def fact($label; $value):
  if ($value // "") == "" then "" else
    "<tr><td width=\"110\" valign=\"top\" style=\"\(font) padding: 4px 0; font-size: 12px; line-height: 18px; color: rgba(255, 255, 255, 0.4);\">\($label)</td>" +
    "<td valign=\"top\" style=\"\(font) padding: 4px 0; font-size: 13px; line-height: 18px; color: rgba(255, 255, 255, 0.8);\">\($value)</td></tr>"
  end;

def advisory:
  [(.id // empty | @html), (.cvss // empty | "CVSS \(.)")] | join(" &nbsp;&middot;&nbsp; ");

def affects:
  [(.component // empty | @html), (.affected // empty | @html)] | join(", ");

def exploited:
  if .exploited == true then "Yes, in the wild" elif .exploited == false then "No reports" else null end;

def source:
  (.source // "") | if test("^https://") then "<a href=\"\(@html)\" style=\"color: #6A78FF;\">\(sub("^https://(www\\.)?"; "") | split("/")[0] | @html)</a>" else null end;

def raised($today):
  if .first_raised == null then null elif .first_raised == $today then "This week" else .first_raised | day("%-d %b %Y") end;

def facts($today):
  [
    fact("Affects"; affects),
    fact("Fixed in"; .fixed_in // null | if . then @html else null end),
    fact("Advisory"; advisory),
    fact("Published"; .published // null | if . then day("%-d %b %Y") else null end),
    fact("First raised"; raised($today)),
    fact("Exploited"; exploited),
    fact("Login needed"; .login // null | if . then @html else null end),
    fact("Source"; source)
  ] | join("") |
  if . == "" then "" else
    "<table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin-top: 12px; border-top: 1px solid #3A3736;\"><tr><td style=\"height: 8px; line-height: 8px; font-size: 0;\" colspan=\"2\">&nbsp;</td></tr>\(.)</table>"
  end;

def command:
  if .command then
    "<div style=\"margin-top: 12px; background-color: #0F0F0F; border-radius: 8px; padding: 10px 14px; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12px; line-height: 18px; color: rgba(255, 255, 255, 0.8);\">\(.command | @html)</div>"
  else "" end;

def card($today):
  "<tr><td bgcolor=\"#1A1818\" style=\"\(font) background-color: #1A1818; border-radius: 16px; padding: 20px 22px;\">" +
  (.severity | pill) +
  "<div style=\"font-size: 17px; line-height: 24px; font-weight: 500; color: #ffffff; padding: 10px 0 6px;\">\(.title | @html)</div>" +
  ((.detail // []) | map("<div style=\"font-size: 14px; line-height: 21px; color: rgba(255, 255, 255, 0.7); padding-bottom: 4px;\">\(@html)</div>") | join("")) +
  facts($today) + command +
  "</td></tr><tr><td style=\"height: 8px; line-height: 8px; font-size: 0;\">&nbsp;</td></tr>";

def tally:
  . as $items |
  [severities[] as $severity | ($items | map(select(.severity == $severity)) | length) | select(. > 0) |
    "<span style=\"display: inline-block; margin: 0 4px; border: 1px solid #3A3736; border-radius: 9999px; padding: 4px 14px; font-size: 13px; line-height: 18px; color: rgba(255, 255, 255, 0.8);\">" +
    "<span style=\"display: inline-block; width: 8px; height: 8px; border-radius: 8px; background-color: \($severity | colour); margin-right: 8px;\"></span>\(.) \($severity)</span>"
  ] | join("");

def dot: {ok: "#4DB48C", warn: "#E5F2B4", fail: "#FF7BDA"}[.];

def change_detail:
  if test("^https://github\\.com/") then
    "<div style=\"padding-top: 10px;\"><a href=\"\(@html)\" style=\"display: inline-block; background-color: #6A78FF; color: #ffffff; border-radius: 9999px; padding: 8px 20px; font-size: 13px; line-height: 18px; font-weight: 500; text-decoration: none;\">Open the pull request</a></div>"
  else
    "<div style=\"font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12px; line-height: 18px; color: rgba(255, 255, 255, 0.5);\">\(@html)</div>"
  end;

def changes:
  if length == 0 then "<tr><td style=\"\(font) padding: 10px 0; font-size: 14px; line-height: 21px; color: rgba(255, 255, 255, 0.5);\">Nothing was changed.</td></tr>" else
    map("<tr><td style=\"\(font) padding: 10px 0; border-bottom: 1px solid #2A2827; font-size: 14px; line-height: 21px; color: rgba(255, 255, 255, 0.8);\">" +
      "<span style=\"display: inline-block; width: 8px; height: 8px; border-radius: 8px; background-color: \(.status | dot); margin-right: 10px;\"></span>\(.summary | @html)" +
      ((.detail // []) | map(change_detail) | join("")) + "</td></tr>") | join("")
  end;

def checked:
  map("<tr><td style=\"\(font) padding: 10px 0; border-bottom: 1px solid #2A2827; font-size: 14px; line-height: 21px; color: rgba(255, 255, 255, 0.7);\">\(.summary | @html)</td></tr>") | join("");

. as $report |
(.needs_you | sort_by(.severity as $severity | severities | index($severity))) as $items |
($items | length) as $count |
(if $count == 0 then "Nothing needs you this week" else "\($count | counted("thing needs"; "things need")) you" end) as $heading |
{
  subject: ("WordPress audit, \(.date | day("%a %-d %b")): " +
    (if $count == 0 then "nothing for you" else "\($count | counted("thing"; "things")) for you, worst is \($items[0].severity)" end)),
  html: ($template
    | fill("DAY"; $report.date | day("%A %-d %B %Y"))
    | fill("HEADING"; $heading)
    | fill("TALLY"; $items | tally)
    | fill("ITEMS"; $items | map(card($report.date)) | join(""))
    | fill("CHANGES"; $report.changes // [] | changes)
    | fill("CHECKED"; $report.checked | checked))
}
