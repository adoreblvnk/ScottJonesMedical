# General Web Development Questions

These are some commonly asked questions from students taking Web Systems and Technologies. I'll update this FAQ from time-to-time, and feel free to email me if you have a question to add!

- **Scott Jones** ([scott.jones@singaporetech.edu.sg](mailto:scott.jones@singaporetech.edu.sg))

***

### When should the `<section>` semantic element be used?

This a common point of confusion even among industry professionals! But if we think about the semantic meaning of the `<section>` tag, then we can reach a general guideline for best practices. The W3C states that the `<section>` element:

*"...represents a generic document or application section. A section, in this context, is a thematic grouping of content..."*

So `<section>` is fairly general (though not as generic as a `<div>`) and can be used in a wide variety of situations. But if we consider the last part of the definition, "thematic grouping of content," then it's reasonable to think of sections as more high-level organizational structures. For example, a website about pets may have two sections, one for dogs and another for cats, then within those sections could be articles about respective breeds. Example:

```html
<main>
  <section>
    <h2>All About Dogs!</h2>
    <article>
      <h3>Poodles</h3>
      <p>
        Poodles are a group of formal dog breeds, the Standard Poodle, Miniature
        Poodle and Toy Poodle...
      </p>
    </article>
    <article>
      <h3>Chihuahua</h3>
      <p>
        The Chihuahua is the smallest breed of dog, and is named after
        the Mexican state of Chihuahua...
      </p>
    </article>
  </section>

  <section>
    <h2>All About Cats!</h2>
    <article>
      <h3>Tabby</h3>
      <p>
        A tabby is any domestic cat with an 'M' on its forehead,
        stripes by its eyes and across its cheeks.
      </p>
    </article>
    <article>
      <h3>Calico</h3>
      <p>
        A calico cat is a domestic cat with a coat that is typically
        25% to 75% white and has large orange and black patches.
      </p>
    </article>
  </section>
</main>
```

So sections are typically used for high level thematic organization of content, although this does not mean it's wrong to use `<section>` in other ways, such as arranging lower level content within another element. However, do not fall into the habit of using `<section>` just for styling purposes - for this the more general `<div>` should be used instead.

### When should the `<article>` semantic element be used?

Unlike the more general `<section>` element, the purpose of the `<article>` element is fairly straightforward. According to the W3C:

*"The article element represents an independent section of a document, page, or site. This could be a forum post, a magazine or newspaper article, a blog entry, a user-submitted comment, or any other independent item of content."*

The idea is that articles are self-contained and independently distributable or reusable. For example, a web browser or other application reading your web page could extract out the `<article>` elements and present them in various ways. This includes text-to-speech engines for the visually impaired.

So use `<article>` whenever you want to organize discrete pieces of content within your web page. Note: it's recommended that `<article>` elements contain a heading (`<h2>` through `<h6>`) as its first child element, and many IDEs, including NetBeans, will warn you if you fail to include a heading in an article.

### Can `<section>` elements be nested within `<article>` elements, or vice versa?

The short answer is yes, either element may include the other, and indeed you will commonly find HTML pages with `<section>` elements containing `<article>` elements, and `<article>` elements containing `<section>` elements. You'll even see pages with `<section>` elements containing other `<section>` elements, and `<article>` elements containing `<article>` elements!

Although you *can* nest these elements, you should only do so if it makes sense for your content. Refer to the previous questions about when to use `<article>` and when to use `<section>` for guidelines.

### Can a web page have more than one `<section>` or `<article>`?

Yes of course! In fact, it's usually the case that if you need to use either the `<section>` or `<article>` elements, you'll want more than one. Think of a book with only one chapter - wouldn't be much point in that.

The only HTML5 semantic element that's restricted to one per page is the `<main>` element.

### When linking to local resources such as images, is it best to use relative or absolute paths?

For local content you should always use relative paths. This is so your links will continue to work even if the root domain or hierarchical structure of the web site should change.

**Correct** linking to local resource with relative path:

```html
<a href="images/large-central-park.jpg">
  <img src="images/central-park.jpg" />
</a>
```

The above should still work even if you move the web page to a different server or change the parent folder.

**Incorrect** way to reference local content using absolute path/URL:

```html
<a href="http://localhost/Lab01/public_html/images/large-central-park.jpg">
  <img src="http://localhost/Lab01/public_html/images/central-park.jpg" />
</a>
```

**(Don't do this!)**

The above will fail if you publish your web app to another server or if you change the parent path (e.g. if you were to change the folder from Lab01 to Lab02).

So always use relative paths for local content.

**However:** when referencing *external* resources (content that's on other web sites), then you must use an absolute/fully qualified URL. Example:

```html
<img src="https://www.planetware.com/photos-large/USNY/new-york-city-central-park-1.jpg"/>
```

### Should `<script>` elements for loading external JavaScript files be placed in the `<head>` or the `<body>`?

You can place `<script>` elements either in the `<head>` or the `<body>`, though the standard convention in modern website development is to place them in the `<head>` for ease of organization.

Once upon a time, back when internet connections were much slower, it was fashionable to put `<script>` tags at the bottom of the `<body>` element. This way the browser would finish loading and laying out the web page before loading and interpreting the JavaScript files, so that the page would display faster for the user. However, with the advent of faster internet speeds, caching and minimizing of JavaScript files, and the introduction of the `async` and `defer` attributes in HTML5, this is no longer an issue in modern websites.

***

# Project Related Questions

This section contains frequently asked questions about the Group Project. I'll update this FAQ from time-to-time, and feel free to email me if you have a question to add!

- **Scott Jones** ([scott.jones@singaporetech.edu.sg](mailto:scott.jones@singaporetech.edu.sg))

### Are we allowed to use templates from external sources?

You are allowed to use the publicly available Bootstrap templates found on [w3schools](https://www.w3schools.com/). However, you should "make it your own" by customizing and implementing your own look-and-feel.

Be aware that using templates from other sites could result in a myriad of issues, including licensing requirements and "code bloat" (getting a bunch of stuff in your project that you don't need and can't explain). Also, you are responsible for any HTML5 validation errors and accessibility issues that are introduced by 3rd party tools.

As a rule, anything you use from outside sources must be properly credited/licensed, and your team must be able to explain what it does and why you're using it. At the end of the day, you'll probably find that it's not worth it, as you're likely to end up spending more time cleaning up bloat and dealing with other issues than you would if you just developed everything yourself.

### For libraries such as Bootstrap and jQuery, are we responsible for knowing how all of the code inside the library itself works?

For standard libraries that are in the public domain, such as Bootstrap or jQuery, you can use them as is, it's not necessary to know all the internals. Just know what it does and how it helps you.

As for other 3rd party code, you would need to explain what it does and justify your use of it, as well as assign proper credit and adhere to any licensing requirements.

### Do we need to provide citations for images we use in our project? If so, where do we put it?

Yes, in general you must credit images from other sources, and typically it goes in the caption. You must also be sure you have permission to use the image and follow any licensing requirements. Students are advised to just create their own images and content if possible, and that way you can avoid any issues with copyright.

Here's an excellent guide on how to properly credit pictures that you use from third party sources:
[https://writtent.com/blog/the-honor-code-of-a-noble-blogger-how-to-cite-pictures/](https://writtent.com/blog/the-honor-code-of-a-noble-blogger-how-to-cite-pictures/)

There are some exceptions that fall under Singapore's Fair Dealing laws (often referred to as "Fair Use" in other countries). Additionally, many companies allow the uncredited use of their assets (e.g. logos, product images, etc.) provided you follow the requirements posted on their website, typically available in a downloadable media kit. These requirements usually state that the image must not be altered and must be used for its original intent & purpose.

### Are we allowed to use AI generated images in our websites?

Yes, you are welcome to use AI generated images, provided you avoid any illegal or misleading content, e.g. "deep fakes" that imitate real people. It's also good practice to label the images as "AI Generated" in the caption, for the benefit of your users. But this depends on the type of website and nature of the images - you wouldn't need to label your AI generated company logo, for example.

### We understand that MySQLi is used as the connector in the Lab. Are we allowed to use PDO for the Project?

Yes, you may use PDO for the project, provided all of your group mates are comfortable with it.

### Are we allowed to use React or similar client-side JavaScript frameworks and libraries for our project?

You are encouraged to explore the use of additional JavaScript libraries in your projects, however there are some caveats.

For example, if you wish to use React, you can *only* do so for client-side rendering - you **can not** use full-stack React-based frameworks such as Next.js, since your server-side technology must use PHP. Refer to "Using React for a part of your existing page" for a guide on using React with other tech stacks. This will require you to set up a modular JavaScript environment using PHP-Vite.

For other JavaScript libraries, discuss with your Lab Instructor or Lecturer first.

### Are we allowed to use PHP frameworks such as Laravel, CakePHP, etc.?

While you are certainly encouraged to investigate such PHP frameworks for consideration in future work, you should generally refrain from using them for the INF1005 Group Project. This is because we did not cover them in the module and there is a steep learning curve which wouldn't be fair to impose upon teammates who aren't already familiar with those frameworks. It would also complicate the assessment process, where instructors will be expecting you to implement what you learned in the labs.