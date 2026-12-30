# Daily articles

Three articles a day, 3 January to 1 February 2027. `PLAN.txt` holds date, time (Dubai), keyword, service page and topic.
A day is one file, for example `2027-01-07.txt`. Push to `main`; the hosting plans the articles within about 15 minutes and publishes each at its time.

## Steps
1. Find the first date in `PLAN.txt` without a file and write that day; two days when fewer than four days are ready.
2. Search each topic: what people ask now, and what changed. Check fees, dates and duties on official sites (.gov.ae, u.ae, wam.ae). A figure found only on private blogs is left out or marked as reported.
3. Write the file in the form of the existing ones, run `python3 build.py`, correct what it names, look over the text once more.
4. Commit the text file and `articles.json`, push.

## Rules
- 430 to 700 words, plain English, own examples (say that they are invented). No text that repeats an older article; a new query is no reason for an article when an older one answers it: choose another topic within the same service.
- Never: invented reviews, clients, numbers or experience, promises of approval, our own prices, tax or legal advice, a phone number.
- Published addresses never change. An article is imported once; later corrections are made in WordPress.
- Links go to `/services/<service>/` (written as the bare service name) or to an article that is already published.
