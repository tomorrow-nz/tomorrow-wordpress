# Turns an audit report into the email's subject and HTML, filling the slots of the compiled template in $template with logos from $icons.
def severities: ["critical", "high", "medium", "low"];
def tone: {
  critical: {text: "#b91c1c", fill: "#fef2f2", edge: "#fecaca", dot: "#dc2626"},
  high: {text: "#c2410c", fill: "#fff7ed", edge: "#fed7aa", dot: "#ea580c"},
  medium: {text: "#a16207", fill: "#fefce8", edge: "#fef08a", dot: "#ca8a04"},
  low: {text: "#52525b", fill: "#f4f4f5", edge: "#e4e4e7", dot: "#a1a1aa"}
}[.];
def status_dot: {ok: "#16a34a", warn: "#ca8a04", fail: "#dc2626"}[.];
def font: "font-family: Saans, 'Helvetica Neue', Helvetica, Arial, sans-serif;";
def mono: "font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;";
def day($format): try (strptime("%Y-%m-%d") | strftime($format)) catch .;
def fill($slot; $value): split("%%\($slot)%%") | join($value);
def counted($one; $many): if . == 1 then "1 \($one)" else "\(.) \($many)" end;
def dot($colour): "<span style=\"display: inline-block; width: 6px; height: 6px; border-radius: 6px; background-color: \($colour); margin-right: 8px; vertical-align: middle;\"></span>";

def icon($key; $size):
  ($icons[$key // ""] // null) as $address |
  if $address then
    "<img class=\"icon\" src=\"\($address | @html)\" alt=\"\" width=\"\($size)\" height=\"\($size)\" style=\"display: inline-block; vertical-align: middle; border-radius: \($size / 4 | floor)px; margin-right: \($size / 2 | floor)px;\" />"
  else "" end;

def logo: .package // .slug // .topic;

def home:
  if .package then "https://packagist.org/packages/\(.package)" elif .slug then "https://wordpress.org/plugins/\(.slug)/" else null end;

def badge:
  tone as $tone |
  "<span style=\"display: inline-block; background-color: \($tone.fill); color: \($tone.text); border: 1px solid \($tone.edge); border-radius: 6px; padding: 1px 8px; font-size: 12px; line-height: 18px; font-weight: 500;\">\(ascii_upcase[0:1] + .[1:])</span>";

def fact($label; $value):
  if ($value // "") == "" then "" else
    "<tr><td class=\"muted\" width=\"120\" valign=\"top\" style=\"\(font) padding: 4px 0; font-size: 13px; line-height: 20px; color: #71717a;\">\($label)</td>" +
    "<td class=\"text\" valign=\"top\" style=\"\(font) padding: 4px 0; font-size: 13px; line-height: 20px; color: #09090b;\">\($value)</td></tr>"
  end;

def escaped: if . then @html else null end;

def advisory:
  [(.id // empty | @html), (.cvss // empty | "CVSS \(.)")] | join(" &nbsp;&middot;&nbsp; ");

def affects:
  [(.component // empty | @html), (.affected // empty | @html)] | join(", ");

def exploited:
  if .exploited == true then "Yes, in the wild" elif .exploited == false then "No reports" else null end;

def source:
  (.source // "") | if test("^https://") then "<a href=\"\(@html)\" style=\"color: #18181b; text-decoration: underline;\">\(sub("^https://(www\\.)?"; "") | split("/")[0] | @html)</a>" else null end;

def raised($today):
  if .first_raised == null then null elif .first_raised == $today then "This week" else .first_raised | day("%-d %b %Y") end;

def facts($today):
  [
    fact("Affects"; affects),
    fact("Fixed in"; .fixed_in | escaped),
    fact("Advisory"; advisory),
    fact("Published"; .published | if . then day("%-d %b %Y") else null end),
    fact("First raised"; raised($today)),
    fact("Exploited"; exploited),
    fact("Login needed"; .login | escaped),
    fact("Source"; source)
  ] | join("") |
  if . == "" then "" else
    "<table class=\"rule\" role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin-top: 14px; border-top: 1px solid #e4e4e7;\"><tr><td style=\"height: 10px; line-height: 10px; font-size: 0;\" colspan=\"2\">&nbsp;</td></tr>\(.)</table>"
  end;

def command:
  if .command then
    "<div class=\"code\" style=\"\(mono) margin-top: 14px; background-color: #f4f4f5; border-radius: 6px; padding: 10px 12px; font-size: 12px; line-height: 18px; color: #18181b;\">\(.command | @html)</div>"
  else "" end;

def link($address; $label):
  if $address then "<a class=\"chip\" href=\"\($address | @html)\" style=\"float: right; margin-left: 6px; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 6px; padding: 1px 8px; font-size: 12px; line-height: 18px; font-weight: 500; color: #09090b; text-decoration: none;\">\($label) &#8599;</a>" else "" end;

def links:
  link((.source // "") | if test("^https://") then . else null end; "Advisory") + link(home; if .package then "Packagist" else "Plugin page" end);

def card($today):
  "<tr><td class=\"card\" bgcolor=\"#ffffff\" style=\"\(font) background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; padding: 20px;\">" +
  (.severity | badge) + links +
  "<div class=\"text\" style=\"font-size: 21px; line-height: 28px; font-weight: 300; letter-spacing: -0.02em; color: #09090b; padding: 14px 0 6px;\">\(icon(logo; 24))\(.title | @html)</div>" +
  ((.detail // []) | map("<div class=\"soft\" style=\"font-size: 14px; line-height: 22px; color: #52525b;\">\(@html)</div>") | join("")) +
  facts($today) + command +
  "</td></tr><tr><td style=\"height: 12px; line-height: 12px; font-size: 0;\">&nbsp;</td></tr>";

def tally:
  . as $items |
  [severities[] as $severity | ($items | map(select(.severity == $severity)) | length) | select(. > 0) |
    "<span class=\"chip\" style=\"display: inline-block; margin-right: 6px; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 6px; padding: 2px 10px; font-size: 12px; line-height: 18px; font-weight: 500; color: #09090b;\">\(dot($severity | tone.dot))\(.) \($severity)</span>"
  ] | join("");

def row($last; $content):
  "<tr><td class=\"row text\" style=\"\(font) padding: 12px 16px; \(if $last then "" else "border-bottom: 1px solid #e4e4e7; " end)font-size: 14px; line-height: 22px; color: #09090b;\">\($content)</td></tr>";

def change_detail:
  if test("^https://github\\.com/") then
    "<div style=\"padding: 10px 0 2px;\"><a class=\"button\" href=\"\(@html)\" style=\"display: inline-block; background-color: #18181b; color: #fafafa; border-radius: 6px; padding: 7px 14px; font-size: 13px; line-height: 20px; font-weight: 500; text-decoration: none;\">Open the pull request</a></div>"
  elif test("^[^ ]+/[^ ]+  [^ ]+ -> [^ ]+$") then
    capture("^(?<package>[^ ]+)  (?<from>[^ ]+) -> (?<to>[^ ]+)$") |
    "<div style=\"padding-top: 8px; font-size: 13px; line-height: 20px;\">\(icon(.package; 16))" +
    "<a class=\"text\" href=\"https://packagist.org/packages/\(.package | @html)\" style=\"color: #09090b; font-weight: 500; text-decoration: none;\">\(.package | @html)</a>" +
    "<span class=\"muted\" style=\"\(mono) font-size: 12px; color: #71717a;\"> &nbsp;\(.from | @html) &rarr; </span>" +
    "<span class=\"chip\" style=\"\(mono) display: inline-block; background-color: #f4f4f5; border: 1px solid #e4e4e7; border-radius: 6px; padding: 0 6px; font-size: 12px; line-height: 18px; color: #09090b;\">\(.to | @html)</span></div>"
  else
    "<div class=\"muted\" style=\"\(mono) font-size: 12px; line-height: 20px; color: #71717a;\">\(@html)</div>"
  end;

def rows(content):
  length as $count | to_entries | map(.key as $index | .value | row($index == $count - 1; content)) | join("");

def changes:
  if length == 0 then [{}] | rows("<span class=\"muted\" style=\"color: #71717a;\">Nothing was changed.</span>") else
    rows(dot(.status | status_dot) + (.summary | @html) + ((.detail // []) | map(change_detail) | join("")))
  end;

def checked:
  if length == 0 then [{}] | rows("<span class=\"muted\" style=\"color: #71717a;\">Nothing else was checked.</span>") else rows(icon(.topic; 16) + "<span class=\"soft\" style=\"color: #52525b;\">\(.summary | @html)</span>") end;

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
