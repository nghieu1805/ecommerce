from pathlib import Path
import re
p = Path('user-profile.php')
text = p.read_text(encoding='utf-8')
text = re.sub(r'(?s)<div class="tab-pane fade" id="v-pills-review".*?<div class="tab-pane fade" id="v-pills-password"', '<div class="tab-pane fade" id="v-pills-password"', text)
text = re.sub(r'(?s)<div class="tab-pane fade" id="v-pills-ticket".*?$', '', text)
p.write_text(text, encoding='utf-8')
print('done')
